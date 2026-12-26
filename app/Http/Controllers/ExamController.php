<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Admin;
use App\Support\ExamChapters;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function guide(Request $request, Exam $exam): View
    {
        abort_unless($exam->accessibleByAdmin($request->user()), 403);

        $guide = $exam->study_guide ?? [];
        if (! $guide && count($exam->selectedChapterIds()) === 1 && $exam->chapter_id) {
            $source = Exam::where('chapter_id', $exam->chapter_id)
                ->where('study_guide->published', true)
                ->has('chapters', '<=', 1)->latest('updated_at')->first();
            if ($source) {
                $guide['topics'] = $source->study_guide['topics'];
            }
        }

        return view('admin.exams.guide', compact('exam', 'guide'));
    }

    public function saveGuide(Request $request, Exam $exam): RedirectResponse
    {
        abort_unless($exam->accessibleByAdmin($request->user()), 403);
        $published = $request->boolean('published');
        $presence = $published ? 'required' : 'nullable';
        $rules = [
            'published' => 'boolean',
            'intro' => "$presence|string|max:4000",
            'topics' => "$presence|string|max:2000",
            'tips' => "$presence|string|max:4000",
        ];
        foreach (['samples' => ['question', 'options', 'answer', 'explanation'], 'faq' => ['question', 'answer']] as $group => $fields) {
            $rules[$group] = "$presence|array|list|max:5";
            foreach (range(0, 4) as $i) {
                $key = "$group.$i";
                $required = $published && ($i === 0 || collect($request->input($key))->contains(fn ($value) => filled($value)));
                $rules[$key] = ($required ? 'required' : 'nullable').'|array:'.implode(',', $fields);
                foreach ($fields as $field) {
                    $rules["$key.$field"] = ($required ? 'required' : 'nullable').'|string|max:1500';
                }
            }
        }
        $data = $request->validate($rules);
        $data['published'] = $published;
        $exam->study_guide = $data;
        $exam->save();

        return back()->with('status', 'Guide saved.');
    }

    public function index(Request $request): View
    {
        $visibleExams = Exam::query();
        $examCount = (clone $visibleExams)->count();
        $resultExamIds = (clone $visibleExams)->visibleToAdmin($request->user())->pluck('slug');
        $classes = AcademicClass::query()->ordered()->get();
        $subjects = Subject::query()->with('academicClasses')->ordered()->get();

        $creators = Admin::query()->whereIn('id', (clone $visibleExams)->select('created_by'))->orderBy('name')->get(['id', 'name']);

        return view('admin.exams.index', compact('examCount', 'resultExamIds', 'classes', 'subjects', 'creators'));
    }

    public function data(Request $request): JsonResponse
    {
        $columns = [
            0 => 'title',
            1 => 'academic_class',
            2 => 'subject',
            3 => 'chapter',
            4 => 'starts_at',
            5 => 'duration_minutes',
            6 => 'offer',
            7 => 'questions_count',
            8 => 'creator',
        ];

        $search = trim((string) $request->input('search.value', ''));
        $classId = (int) $request->input('class_id', 0) ?: null;
        $subjectId = (int) $request->input('subject_id', 0) ?: null;
        $creatorId = (int) $request->input('creator_id', 0) ?: null;
        $status = $request->input('status');
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 10);
        $length = $length === -1 ? 100 : min(max($length, 1), 100);
        $orderColumn = $columns[(int) $request->input('order.0.column', 0)] ?? 'title';
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $baseQuery = Exam::query()
            ->with(['academicClass', 'subject', 'chapter', 'creator'])
            ->withCount('questions');

        $total = (clone $baseQuery)->count();

        $filteredQuery = (clone $baseQuery)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('duration_minutes', 'like', "%{$search}%")
                        ->orWhere('first_prize', 'like', "%{$search}%")
                        ->orWhere('second_prize', 'like', "%{$search}%")
                        ->orWhere('third_prize', 'like', "%{$search}%")
                        ->orWhereHas('academicClass', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('chapters', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('creator', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($classId, fn (Builder $query) => $query->where('academic_class_id', $classId))
            ->when($subjectId, fn (Builder $query) => $query->where('subject_id', $subjectId))
            ->when($creatorId, fn (Builder $query) => $query->where('created_by', $creatorId))
            ->when($status === 'upcoming', fn (Builder $query) => $query->whereDate('starts_at', '>', today()))
            ->when($status === 'expired', fn (Builder $query) => $query->whereDate('ends_at', '<', today()))
            ->when($status === 'running', fn (Builder $query) => $query->where(function (Builder $query) {
                $query->whereNull('starts_at')->orWhereDate('starts_at', '<=', today());
            })->where(function (Builder $query) {
                $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', today());
            }));

        $filtered = (clone $filteredQuery)->count();

        $exams = $this->orderExamData($filteredQuery, $orderColumn, $orderDirection)
            ->skip($start)
            ->take($length)
            ->get();

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => $exams->map(fn (Exam $exam) => [
                'title' => e($exam->title),
                'academic_class' => e($exam->academicClass->name ?? '-'),
                'subject' => e($exam->subject->name ?? '-'),
                'chapter' => e($exam->chapter_names),
                'schedule' => $this->scheduleHtml($exam),
                'duration' => $exam->duration_minutes ? e($exam->duration_minutes . ' mins') : '-',
                'offer' => $this->offerHtml($exam),
                'questions_count' => $exam->questions_count,
                'creator' => e($exam->creator?->name ?? 'Unknown'),
                'actions' => $this->actionsHtml($exam),
            ]),
        ]);
    }

    public function editData(Exam $exam): JsonResponse
    {
        $exam->load(['academicClass', 'subject', 'chapter'])->loadCount('questions');

        return response()->json([
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'academic_class_id' => $exam->academic_class_id,
                'subject_id' => $exam->subject_id,
                'chapter_id' => $exam->chapter_id,
                'chapter_ids' => $exam->selectedChapterIds(),
                'starts_at' => optional($exam->starts_at)->format('Y-m-d'),
                'ends_at' => optional($exam->ends_at)->format('Y-m-d'),
                'duration_minutes' => $exam->duration_minutes,
                'first_prize' => $exam->first_prize,
                'second_prize' => $exam->second_prize,
                'third_prize' => $exam->third_prize,
                'questions_count' => $exam->questions_count,
                'question_ids' => $exam->questions()->pluck('questions.id')->map(fn ($id) => (string) $id)->values(),
                'update_url' => route('exams.update', $exam),
            ],
        ]);
    }

    public function questionOptions(Request $request): JsonResponse
    {
        $data = $request->validate(ExamChapters::rules($request, $request->input('academic_class_id')) + [
            'academic_class_id' => ['required', 'integer', 'exists:academic_classes,id'],
            'subject_id' => [
                'required',
                'integer',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $request->input('academic_class_id')),
            ],

        ]);

        $questions = Question::query()
            ->select(['id', 'question_text'])
            ->where('academic_class_id', $data['academic_class_id'])
            ->where('subject_id', $data['subject_id'])
            ->whereIn('chapter_id', $data['chapter_ids'])
            ->latest()
            ->get()
            ->map(fn (Question $question) => [
                'id' => $question->id,
                'text' => $question->question_text,
            ]);

        return response()->json(['questions' => $questions]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'question_selection_mode' => $request->input('question_selection_mode', 'manual'),
        ]);

        $data = $request->validate(ExamChapters::rules($request, $request->input('academic_class_id')) + [
            'title' => ['required', 'string', 'max:255'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'subject_id' => [
                'required',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $request->input('academic_class_id')),
            ],

            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), 'after_or_equal:starts_at')],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'first_prize' => ['nullable', 'string', 'max:255'],
            'second_prize' => ['nullable', 'string', 'max:255'],
            'third_prize' => ['nullable', 'string', 'max:255'],
            'question_selection_mode' => ['required', Rule::in(['manual', 'random'])],
            'random_question_count' => ['nullable', 'required_if:question_selection_mode,random', 'integer', 'min:1', 'max:500'],
            'question_ids' => ['nullable', 'required_if:question_selection_mode,manual', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        $academicClass = AcademicClass::findOrFail($data['academic_class_id']);
        $subject = Subject::findOrFail($data['subject_id']);
        $chapters = Chapter::query()
            ->whereKey($data['chapter_ids'])
            ->where('academic_class_id', $academicClass->id)
            ->where('subject_id', $subject->id)
            ->get();

        if ($chapters->count() !== count($data['chapter_ids'])) {
            throw ValidationException::withMessages([
                'chapter_id' => 'Selected class and subject অনুযায়ী সঠিক oddhay / chapter select করুন।',
            ]);
        }

        if ($data['question_selection_mode'] === 'random') {
            $questionIds = $this->randomQuestionIds($data, $academicClass, $subject);
        } else {
            $questionIds = Question::query()
                ->whereIn('id', $data['question_ids'])
                ->where('academic_class_id', $academicClass->id)
                ->where('subject_id', $subject->id)
                ->whereIn('chapter_id', $data['chapter_ids'])
                ->pluck('id');

            if ($questionIds->count() !== count(array_unique($data['question_ids']))) {
                throw ValidationException::withMessages([
                    'question_ids' => 'Selected class, subject এবং oddhay / chapter অনুযায়ী question select করুন।',
                ]);
            }

        }

        DB::transaction(function () use ($request, $data, $academicClass, $subject, $questionIds) {
            $exam = Exam::create([
                'created_by' => $request->user()->id,
                'academic_class_id' => $academicClass->id,
                'subject_id' => $subject->id,
                'chapter_id' => $data['chapter_ids'][0],
                'title' => $data['title'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'duration_minutes' => $data['duration_minutes'],
                'first_prize' => $data['first_prize'] ?? null,
                'second_prize' => $data['second_prize'] ?? null,
                'third_prize' => $data['third_prize'] ?? null,
            ]);

            $exam->chapters()->sync($data['chapter_ids']);
            $exam->questions()->sync($questionIds);
        });

        return back()->with('status', 'Exam added.');
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        $exam->delete();

        return back()->with('status', 'Exam deleted.');
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $request->merge([
            'question_selection_mode' => $request->input('question_selection_mode', 'manual'),
        ]);

        $data = $request->validate(ExamChapters::rules($request, $request->input('academic_class_id')) + [
            'title' => ['required', 'string', 'max:255'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'subject_id' => [
                'required',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $request->input('academic_class_id')),
            ],

            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), 'after_or_equal:starts_at')],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'first_prize' => ['nullable', 'string', 'max:255'],
            'second_prize' => ['nullable', 'string', 'max:255'],
            'third_prize' => ['nullable', 'string', 'max:255'],
            'question_selection_mode' => ['required', Rule::in(['manual', 'random'])],
            'random_question_count' => ['nullable', 'required_if:question_selection_mode,random', 'integer', 'min:1', 'max:500'],
            'question_ids' => ['nullable', 'required_if:question_selection_mode,manual', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        $academicClass = AcademicClass::findOrFail($data['academic_class_id']);
        $subject = Subject::findOrFail($data['subject_id']);
        $chapters = Chapter::query()
            ->whereKey($data['chapter_ids'])
            ->where('academic_class_id', $academicClass->id)
            ->where('subject_id', $subject->id)
            ->get();

        if ($chapters->count() !== count($data['chapter_ids'])) {
            throw ValidationException::withMessages([
                'chapter_id' => 'Selected class and subject অনুযায়ী সঠিক oddhay / chapter select করুন।',
            ]);
        }

        if ($data['question_selection_mode'] === 'random') {
            $questionIds = $this->randomQuestionIds($data, $academicClass, $subject);
        } else {
            $questionIds = Question::query()
                ->whereIn('id', $data['question_ids'])
                ->where('academic_class_id', $academicClass->id)
                ->where('subject_id', $subject->id)
                ->whereIn('chapter_id', $data['chapter_ids'])
                ->pluck('id');

            if ($questionIds->count() !== count(array_unique($data['question_ids']))) {
                throw ValidationException::withMessages([
                    'question_ids' => 'Selected class, subject এবং oddhay / chapter অনুযায়ী question select করুন।',
                ]);
            }

        }

        DB::transaction(function () use ($exam, $data, $academicClass, $subject, $questionIds) {
            if (($exam->study_guide['published'] ?? false)
                && collect($exam->selectedChapterIds())->sort()->values()->all() != collect($data['chapter_ids'])->sort()->values()->all()) {
                $exam->study_guide = array_merge($exam->study_guide, ['published' => false]);
            }
            $exam->update([
                'title' => $data['title'],
                'academic_class_id' => $academicClass->id,
                'subject_id' => $subject->id,
                'chapter_id' => $data['chapter_ids'][0],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'duration_minutes' => $data['duration_minutes'],
                'first_prize' => $data['first_prize'] ?? null,
                'second_prize' => $data['second_prize'] ?? null,
                'third_prize' => $data['third_prize'] ?? null,
            ]);

            $exam->chapters()->sync($data['chapter_ids']);
            $exam->questions()->sync($questionIds);
        });

        return back()->with('status', 'Exam updated.');
    }

    private function randomQuestionIds(array $data, AcademicClass $academicClass, Subject $subject): Collection
    {
        $questionIds = Question::query()
            ->where('academic_class_id', $academicClass->id)
            ->where('subject_id', $subject->id)
            ->whereIn('chapter_id', $data['chapter_ids'])
            ->inRandomOrder()
            ->limit((int) $data['random_question_count'])
            ->pluck('id');

        if ($questionIds->count() !== (int) $data['random_question_count']) {
            throw ValidationException::withMessages([
                'random_question_count' => 'Selected class, subject and oddhay / chapter e eto question available nei.',
            ]);
        }

        return $questionIds;
    }

    private function orderExamData(Builder $query, string $column, string $direction): Builder
    {
        return match ($column) {
            'creator' => $query->orderBy(
                Admin::select('name')->whereColumn('admins.id', 'exams.created_by'),
                $direction
            )->orderBy('exams.id'),
            'academic_class' => $query->orderBy(
                AcademicClass::select('name')->whereColumn('academic_classes.id', 'exams.academic_class_id'),
                $direction
            ),
            'subject' => $query->orderBy(
                Subject::select('name')->whereColumn('subjects.id', 'exams.subject_id'),
                $direction
            ),
            'chapter' => $query->orderBy(
                Chapter::select('name')->whereColumn('chapters.id', 'exams.chapter_id'),
                $direction
            ),
            'duration_minutes', 'starts_at', 'questions_count' => $query->orderBy($column, $direction),
            default => $query->orderBy('title', $direction),
        };
    }

    private function scheduleHtml(Exam $exam): string
    {
        if (! $exam->starts_at && ! $exam->ends_at) {
            return '<span class="muted">All time running</span>';
        }

        return '<strong>' . e($exam->starts_at?->format('M d, Y') ?? 'Any time') . '</strong><br>'
            . '<span class="muted">to ' . e($exam->ends_at?->format('M d, Y') ?? 'No deadline') . '</span>';
    }

    private function offerHtml(Exam $exam): string
    {
        if (! $exam->hasPrizes()) {
            return '<span class="muted">No offer</span>';
        }

        return '<span class="muted">'
            . '1st: ' . e($exam->first_prize ?: '-') . '<br>'
            . '2nd: ' . e($exam->second_prize ?: '-') . '<br>'
            . '3rd: ' . e($exam->third_prize ?: '-')
            . '</span>';
    }

    private function actionsHtml(Exam $exam): string
    {
        return view('admin.exams.partials.actions', compact('exam'))->render();
    }
}

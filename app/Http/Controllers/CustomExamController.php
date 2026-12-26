<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Support\ExamChapters;
use App\Models\CustomExam;
use App\Models\CustomExamAttempt;
use App\Models\Question;
use App\Models\ReferralCredit;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomExamController extends Controller
{
    public function create(Request $request): View
    {
        $subjects = Subject::query()
            ->whereHas('academicClasses', fn ($query) => $query->whereKey($request->user()->academic_class_id))
            ->ordered()
            ->get();
        $customExams = CustomExam::query()
            ->with(['subject', 'chapter', 'attempts' => fn ($query) => $query
                ->where('user_id', $request->user()->id)
                ->latest('submitted_at')
                ->latest()])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->take(8)
            ->get();

        return view('custom-exams.create', compact('subjects', 'customExams'));
    }

    public function chapterOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => [
                'required',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $request->user()->academic_class_id),
            ],
        ]);

        $chapters = Chapter::query()
            ->where('academic_class_id', $request->user()->academic_class_id)
            ->where('subject_id', $data['subject_id'])
            ->ordered()
            ->get(['id', 'chapter_no', 'name']);

        return response()->json([
            'chapters' => $chapters->map(fn (Chapter $chapter) => [
                'id' => $chapter->id,
                'name' => $chapter->display_name,
            ]),
        ]);
    }

    public function questionCount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => [
                'required',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $request->user()->academic_class_id),
            ],
            ...ExamChapters::rules($request, $request->user()->academic_class_id),
        ]);

        $count = Question::query()
            ->where('academic_class_id', $request->user()->academic_class_id)
            ->where('subject_id', $data['subject_id'])
            ->whereIn('chapter_id', $data['chapter_ids'])
            ->where('is_active', true)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->academic_class_id, 403);

        $data = $request->validate([
            'subject_id' => [
                'required',
                Rule::exists('academic_class_subject', 'subject_id')
                    ->where('academic_class_id', $user->academic_class_id),
            ],
            ...ExamChapters::rules($request, $request->user()->academic_class_id),
            'question_count' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $subject = Subject::findOrFail($data['subject_id']);
        $chapters = Chapter::query()
            ->whereKey($data['chapter_ids'])
            ->where('academic_class_id', $user->academic_class_id)
            ->where('subject_id', $subject->id)
            ->get();

        if ($chapters->count() !== count($data['chapter_ids'])) {
            throw ValidationException::withMessages([
                'chapter_id' => 'Selected subject অনুযায়ী সঠিক oddhay / chapter select করুন।',
            ]);
        }

        $questions = Question::query()
            ->where('academic_class_id', $user->academic_class_id)
            ->where('subject_id', $subject->id)
            ->whereIn('chapter_id', $data['chapter_ids'])
            ->where('is_active', true)
            ->inRandomOrder()
            ->limit((int) $data['question_count'])
            ->get();

        if ($questions->count() < (int) $data['question_count']) {
            throw ValidationException::withMessages([
                'question_count' => 'Selected subject and oddhay / chapter e eto question available nei.',
            ]);
        }

        $customExam = DB::transaction(function () use ($user, $subject, $chapters, $questions, $data) {
            $customExam = CustomExam::create([
                'user_id' => $user->id,
                'academic_class_id' => $user->academic_class_id,
                'subject_id' => $subject->id,
                'chapter_id' => $data['chapter_ids'][0],
                'title' => (string) str($subject->name . ' - ' . $chapters->pluck('display_name')->implode(', ') . ' Custom Exam')->limit(252),
                'question_count' => (int) $data['question_count'],
                'total_marks' => (int) $questions->sum('marks'),
            ]);

            $customExam->chapters()->sync($data['chapter_ids']);
            $customExam->questions()->sync($questions->pluck('id'));

            return $customExam;
        });

        return redirect()->route('custom-exams.show', $customExam);
    }

    public function show(Request $request, CustomExam $customExam): View
    {
        $this->authorizeCustomExam($request, $customExam);

        $customExam->load(['academicClass', 'subject', 'chapter', 'questions.options']);
        $existingAttempt = $customExam->attempts()
            ->where('user_id', $request->user()->id)
            ->latest('submitted_at')
            ->latest()
            ->first();

        return view('custom-exams.show', compact('customExam', 'existingAttempt'));
    }

    public function submit(Request $request, CustomExam $customExam): RedirectResponse
    {
        $this->authorizeCustomExam($request, $customExam);

        if ($existingAttempt = $customExam->attempts()->where('user_id', $request->user()->id)->first()) {
            return redirect()->route('custom-exam-attempts.result', $existingAttempt);
        }

        $customExam->load('questions.options');
        $submittedAnswers = $request->input('answers', []);

        $attempt = DB::transaction(function () use ($request, $customExam, $submittedAnswers) {
            $score = 0;
            $attempt = CustomExamAttempt::create([
                'custom_exam_id' => $customExam->id,
                'user_id' => $request->user()->id,
                'status' => 'graded',
                'score' => 0,
                'total_marks' => $customExam->total_marks,
                'started_at' => now(),
                'submitted_at' => now(),
            ]);

            foreach ($customExam->questions as $question) {
                $selectedIds = collect($submittedAnswers[$question->id] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values();

                $correctIds = $question->options
                    ->where('is_correct', true)
                    ->pluck('id')
                    ->sort()
                    ->values();

                $isCorrect = $selectedIds->isNotEmpty() && $selectedIds->all() === $correctIds->all();
                $marksAwarded = $isCorrect ? $question->marks : 0;
                $score += $marksAwarded;

                if ($selectedIds->isEmpty()) {
                    $attempt->answers()->create([
                        'question_id' => $question->id,
                        'question_option_id' => null,
                        'is_correct' => false,
                        'marks_awarded' => 0,
                    ]);

                    continue;
                }

                foreach ($selectedIds as $optionId) {
                    $attempt->answers()->create([
                        'question_id' => $question->id,
                        'question_option_id' => $optionId,
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksAwarded,
                    ]);
                }
            }

            $attempt->update(['score' => $score]);
            ReferralCredit::awardFor($request->user('web'));

            return $attempt;
        }, 3);

        return redirect()->route('custom-exam-attempts.result', $attempt);
    }

    public function results(Request $request): View
    {
        $attempts = CustomExamAttempt::query()
            ->with(['customExam.subject', 'customExam.chapter'])
            ->where('user_id', $request->user()->id)
            ->latest('submitted_at')
            ->latest()
            ->get();

        return view('custom-exams.results', compact('attempts'));
    }

    public function result(Request $request, CustomExamAttempt $attempt): View
    {
        abort_unless((int) $attempt->user_id === (int) $request->user()->id || $request->user()->is_admin, 403);

        $attempt->load(['customExam.questions.options', 'customExam.subject', 'customExam.chapter', 'answers.option']);

        return view('custom-exams.result', compact('attempt'));
    }

    private function authorizeCustomExam(Request $request, CustomExam $customExam): void
    {
        abort_unless(
            (int) $customExam->user_id === (int) $request->user()->id || $request->user()->is_admin,
            403
        );
    }
}

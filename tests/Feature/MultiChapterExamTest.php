<?php

namespace Tests\Feature;

use App\Models\{AcademicClass, Admin, Chapter, CustomExam, Exam, Question, Student, Subject};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiChapterExamTest extends TestCase
{
    use RefreshDatabase;

    private function fixtures(): array
    {
        $class = AcademicClass::create(['name' => 'Class 6']);
        $subject = Subject::create(['name' => 'Math']);
        $subject->academicClasses()->attach($class);
        $chapters = collect(['Numbers', 'Algebra', 'Geometry'])->map(fn ($name, $index) => Chapter::create([
            'academic_class_id' => $class->id, 'subject_id' => $subject->id, 'name' => $name,
            'priority' => $index,
        ]));
        $questions = $chapters->map(fn ($chapter) => Question::create([
            'academic_class_id' => $class->id, 'subject_id' => $subject->id, 'chapter_id' => $chapter->id,
            'question_text' => $chapter->name.' question', 'type' => 'single_choice', 'marks' => 1, 'is_active' => true,
        ]));
        $payload = ['academic_class_id' => $class->id, 'subject_id' => $subject->id,
            'chapter_ids' => $chapters->take(2)->pluck('id')->all(), 'title' => 'Combined exam',
            'duration_minutes' => 30, 'question_ids' => $questions->take(2)->pluck('id')->all()];

        return [$class, $subject, $chapters, $questions, $payload];
    }

    public function test_admin_can_create_edit_and_randomly_select_across_chapters(): void
    {
        [$class, $subject, $chapters, $questions, $payload] = $this->fixtures();
        $this->actingAs(Admin::factory()->create(['is_admin' => true]));
        $this->getJson(route('admin.exams.questions.options', $payload))->assertOk()->assertJsonCount(2, 'questions');
        $this->post(route('exams.store'), $payload)->assertSessionHasNoErrors();
        $exam = Exam::firstOrFail();
        $this->assertEquals($payload['chapter_ids'], $exam->selectedChapterIds());
        $this->assertEquals($payload['question_ids'], $exam->questions->modelKeys());
        $this->getJson(route('admin.exams.edit-data', $exam))->assertOk()->assertJsonPath('exam.chapter_ids', $payload['chapter_ids']);
        $this->getJson(route('admin.exams.data', ['search' => ['value' => 'Algebra']]))->assertOk()
            ->assertJsonPath('recordsFiltered', 1)->assertSee('Numbers, Algebra');
        $payload['chapter_ids'] = [$chapters[1]->id, $chapters[2]->id];
        $payload['question_selection_mode'] = 'random';
        $payload['random_question_count'] = 2;
        unset($payload['question_ids']);
        $this->patch(route('exams.update', $exam), $payload)->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing($questions->slice(1)->pluck('id')->all(), $exam->fresh()->questions->modelKeys());
        $this->assertEquals($payload['chapter_ids'], $exam->fresh()->selectedChapterIds());
        $this->post(route('exams.store'), $payload)->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing($questions->slice(1)->pluck('id')->all(), Exam::latest('id')->first()->questions->modelKeys());
        $payload['random_question_count'] = 3;
        $this->post(route('exams.store'), $payload)->assertSessionHasErrors('random_question_count');
    }

    public function test_invalid_chapters_and_questions_are_rejected(): void
    {
        [$class, $subject, $chapters, $questions, $payload] = $this->fixtures();
        $this->actingAs(Admin::factory()->create(['is_admin' => true]));
        $this->post(route('exams.store'), array_replace($payload, ['chapter_ids' => []]))->assertSessionHasErrors('chapter_ids');
        $this->post(route('exams.store'), array_replace($payload, ['chapter_ids' => [$chapters[0]->id, $chapters[0]->id]]))->assertSessionHasErrors('chapter_ids.0');
        $this->post(route('exams.store'), array_replace($payload, ['question_ids' => [$questions[2]->id]]))->assertSessionHasErrors('question_ids');
        $otherSubject = Subject::create(['name' => 'Bangla']);
        $chapters[2]->update(['subject_id' => $otherSubject->id]);
        $payload['chapter_ids'][] = $chapters[2]->id;
        $this->post(route('exams.store'), $payload)->assertSessionHasErrors('chapter_ids.2');
        $this->getJson(route('admin.exams.questions.options', $payload))->assertUnprocessable();
        $this->assertDatabaseCount('exams', 0);
    }

    public function test_custom_exams_count_and_select_from_multiple_chapters(): void
    {
        [$class, $subject, $chapters, $questions, $payload] = $this->fixtures();
        $this->actingAs(Student::factory()->create(['academic_class_id' => $class->id, 'is_admin' => false]));
        $payload['question_count'] = 2;
        $this->getJson(route('custom-exams.questions.count', $payload))->assertOk()->assertJsonPath('count', 2);
        $this->post(route('custom-exams.store'), $payload)->assertSessionHasNoErrors();
        $exam = CustomExam::firstOrFail();
        $this->assertEquals($payload['chapter_ids'], $exam->selectedChapterIds());
        $this->assertEqualsCanonicalizing($payload['question_ids'], $exam->questions->modelKeys());
        $this->get(route('custom-exams.show', $exam))->assertOk()->assertSee('Numbers, Algebra');
        $chapters[1]->update(['priority' => 0]);
        $chapters[0]->update(['priority' => 20]);
        $this->assertSame([$chapters[1]->id, $chapters[0]->id], $exam->fresh()->selectedChapterIds());
        $this->get(route('custom-exams.show', $exam))->assertOk()->assertSee('Algebra, Numbers');
        $otherClass = AcademicClass::create(['name' => 'Class 7']);
        $chapters[2]->update(['academic_class_id' => $otherClass->id]);
        $payload['chapter_ids'][] = $chapters[2]->id;
        $this->getJson(route('custom-exams.questions.count', $payload))->assertUnprocessable();
        $this->post(route('custom-exams.store'), $payload)->assertSessionHasErrors('chapter_ids.2');
    }
}

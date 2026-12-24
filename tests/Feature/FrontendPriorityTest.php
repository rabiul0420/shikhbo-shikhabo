<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendPriorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_and_chapter_priorities_control_public_exams_and_custom_exam_choices(): void
    {
        $class = AcademicClass::create(['name' => 'Class 5']);
        $alpha = Subject::create(['name' => 'Alpha', 'priority' => 20]);
        $zulu = Subject::create(['name' => 'Zulu', 'priority' => 5]);
        $class->subjects()->attach([$alpha->id, $zulu->id]);
        $chapters = [];
        $exams = [];
        foreach ([[$alpha, '1', 0], [$zulu, '1', 20], [$zulu, '9', 5]] as [$subject, $number, $priority]) {
            $chapter = Chapter::create([
                'academic_class_id' => $class->id, 'subject_id' => $subject->id,
                'name' => 'Chapter '.$number, 'chapter_no' => $number, 'priority' => $priority,
            ]);
            $chapters[] = $chapter;
            $exams[] = Exam::create([
                'academic_class_id' => $class->id, 'subject_id' => $subject->id,
                'chapter_id' => $chapter->id, 'title' => $subject->name.' exam '.$number,
            ]);
        }
        $expected = [$exams[2]->id, $exams[1]->id, $exams[0]->id];
        foreach (['/', '/bn'] as $path) {
            $this->get($path)->assertOk()->assertViewHas('exams', fn ($items) => $items->modelKeys() === $expected);
        }
        $this->get(route('classes.exams', $class->slug))->assertOk()
            ->assertViewHas('exams', fn ($items) => $items->modelKeys() === $expected);

        $student = Student::factory()->create(['academic_class_id' => $class->id]);
        $this->actingAs($student)->get(route('custom-exams.create'))->assertOk()
            ->assertViewHas('subjects', fn ($items) => $items->modelKeys() === [$zulu->id, $alpha->id]);
        $this->getJson(route('custom-exams.chapters.options', ['subject_id' => $zulu->id]))
            ->assertOk()->assertJsonPath('chapters.0.id', $chapters[2]->id)
            ->assertJsonPath('chapters.1.id', $chapters[1]->id);
    }
}

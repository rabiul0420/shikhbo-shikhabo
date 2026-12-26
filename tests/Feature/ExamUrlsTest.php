<?php

namespace Tests\Feature;

use App\Models\{AcademicClass, Admin, Chapter, Exam, Subject};
use App\Routing\ExamUrls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamUrlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_aliases_are_unique_and_reversible(): void
    {
        $aliases = ExamUrls::aliases();
        $this->assertCount(328, array_unique($aliases));
        $this->assertEmpty(array_intersect(array_keys($aliases), $aliases));
        foreach ($aliases as $old => $new) {
            $this->assertMatchesRegularExpression('/^class-[a-z0-9-]+-mcq(-set-\d+)?$/', $new);
            $this->assertSame($old, ExamUrls::stored($new));
        }
    }

    public function test_links_and_permanent_redirects_are_domain_specific(): void
    {
        $class = AcademicClass::create(['name' => 'Class 6']);
        $subject = Subject::create(['name' => 'ICT']);
        $keys = ['academic_class_id' => $class->id, 'subject_id' => $subject->id];
        $chapter = Chapter::create($keys + ['name' => 'Chapter 4']);
        $exam = Exam::create($keys + [
            'created_by' => Admin::factory()->create()->id,
            'chapter_id' => $chapter->id,
            'title' => 'Exam 195',
        ]);
        foreach (['', '/bn'] as $prefix) {
            $base = 'https://shikhbo-shikhabo.com'.$prefix.'/exams/';
            $new = $base.'class-6-ict-chapter-4-mcq';
            foreach (['exam-195', $exam->id] as $old) {
                $this->get($base.$old.'?ref=abc')->assertStatus(301)->assertRedirect($new.'?ref=abc');
            }
            $this->get($new)->assertOk()->assertSee($new, false);
            $this->assertSame($new, route('exams.show', $exam));
            $other = 'https://bdmodeltest.com'.$prefix.'/exams/exam-195';
            $this->get($other)->assertOk()->assertSee($other, false);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Admin;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChapterSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_chapter_order_is_saved_validated_and_used_in_lists_and_options(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        $class = AcademicClass::create(['name' => 'Class 5']);
        $subject = Subject::create(['name' => 'Math']);
        $class->subjects()->attach($subject);
        $data = ['academic_class_id' => $class->id, 'subject_id' => $subject->id];
        $first = Chapter::create($data + ['name' => 'First', 'chapter_no' => '1', 'priority' => 20]);

        $this->actingAs($admin)->post(route('admin.chapters.store'), $data + [
            'name' => 'Second', 'chapter_no' => '2', 'priority' => 5,
        ])->assertSessionHasNoErrors();
        $second = Chapter::where('name', 'Second')->firstOrFail();
        $this->assertSame(5, $second->priority);
        $this->get(route('admin.academic.chapters'))->assertOk()
            ->assertViewHas('chapters', fn ($chapters) => $chapters->modelKeys() === [$second->id, $first->id]);
        $this->getJson(route('admin.academic.chapters.options', $data))->assertOk()
            ->assertJsonPath('chapters.0.id', $second->id);

        $this->patch(route('admin.chapters.update', $second), $data + [
            'name' => 'Second', 'chapter_no' => '2', 'priority' => 30,
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.academic.chapters'))->assertOk()
            ->assertViewHas('chapters', fn ($chapters) => $chapters->modelKeys() === [$first->id, $second->id]);

        $this->patch(route('admin.chapters.update', $second), $data + [
            'name' => 'Second', 'chapter_no' => '2', 'priority' => -1,
        ])->assertSessionHasErrors('priority');
        $this->assertSame(30, $second->fresh()->priority);
    }
}

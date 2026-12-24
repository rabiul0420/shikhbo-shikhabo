<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Admin;
use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InlinePriorityTest extends TestCase
{
    use RefreshDatabase;

    private function items(Admin $owner): array
    {
        $class = AcademicClass::create(['name' => 'Class 5', 'created_by' => $owner->id]);
        $subject = Subject::create(['name' => 'Math', 'created_by' => $owner->id]);
        $class->subjects()->attach($subject);
        $chapter = Chapter::create([
            'name' => 'Algebra', 'chapter_no' => '1', 'created_by' => $owner->id,
            'academic_class_id' => $class->id, 'subject_id' => $subject->id,
        ]);

        return ['classes' => $class, 'subjects' => $subject, 'chapters' => $chapter];
    }

    public function test_inline_priority_changes_only_priority_and_preserves_relationships(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        $items = $this->items($admin);
        $this->actingAs($admin);

        foreach ($items as $type => $item) {
            $before = $item->getAttributes();
            $url = route('admin.academic.priority.update', ['type' => $type, 'id' => $item->id]);
            $this->get(route('admin.academic.'.$type))->assertOk()->assertSee($url)->assertSee('inline-priority');
            $this->patchJson($url, ['priority' => 7, 'name' => 'Unwanted rename'])
                ->assertOk()->assertJsonPath('priority', 7);
            $this->assertSame(7, $item->fresh()->priority);
            foreach (array_diff_key($before, array_flip(['priority', 'updated_at'])) as $key => $value) {
                $this->assertEquals($value, $item->fresh()->getAttributes()[$key]);
            }
            foreach ([-1, 'invalid', 1.5, 4294967296, null] as $invalid) {
                $this->patchJson($url, ['priority' => $invalid])->assertUnprocessable()->assertJsonValidationErrors('priority');
                $this->assertSame(7, $item->fresh()->priority);
            }
            $this->patchJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('priority');
            $this->from(route('admin.academic.'.$type))->patch($url, ['priority' => 0])
                ->assertRedirect(route('admin.academic.'.$type))->assertSessionHasNoErrors();
            $this->assertSame(0, $item->fresh()->priority);
        }
        $this->assertSame([$items['subjects']->id], $items['classes']->subjects()->pluck('subjects.id')->all());
    }

    public function test_exam_managers_can_only_update_their_own_items(): void
    {
        $owner = Admin::factory()->create(['is_admin' => true, 'admin_role' => 'exam_manager']);
        $other = Admin::factory()->create(['is_admin' => true, 'admin_role' => 'exam_manager']);
        $owned = $this->items($owner);
        $this->actingAs($owner);
        foreach ($owned as $type => $item) {
            $url = route('admin.academic.priority.update', ['type' => $type, 'id' => $item->id]);
            $this->patchJson($url, ['priority' => 3])->assertOk();
            $this->actingAs($other)->patchJson($url, ['priority' => 9])->assertForbidden();
            $this->assertSame(3, $item->fresh()->priority);
            $this->get(route('admin.academic.'.$type))->assertOk()->assertDontSee($url);
            $this->actingAs($owner);
        }
    }

    public function test_guests_cannot_update_priority(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        foreach ($this->items($admin) as $type => $item) {
            $this->patchJson(route('admin.academic.priority.update', ['type' => $type, 'id' => $item->id]), ['priority' => 9])
                ->assertRedirect(route('admin.login'));
            $this->assertSame(0, $item->fresh()->priority);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Admin;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_order_is_saved_and_used_on_the_list(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        $class = AcademicClass::create(['name' => 'Class 5']);
        Subject::create(['name' => 'Alpha', 'priority' => 20]);

        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Zulu', 'priority' => 5, 'academic_class_ids' => [$class->id],
        ])->assertSessionHasNoErrors();
        $subject = Subject::where('name', 'Zulu')->firstOrFail();
        $this->assertSame(5, $subject->priority);
        $this->get(route('admin.academic.subjects'))->assertOk()
            ->assertViewHas('subjects', fn ($subjects) => $subjects->pluck('name')->all() === ['Zulu', 'Alpha']);

        $this->patch(route('admin.subjects.update', $subject), [
            'name' => 'Zulu', 'priority' => 30, 'academic_class_ids' => [$class->id],
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.academic.subjects'))->assertOk()
            ->assertViewHas('subjects', fn ($subjects) => $subjects->pluck('name')->all() === ['Alpha', 'Zulu']);

        $this->patch(route('admin.subjects.update', $subject), [
            'name' => 'Zulu', 'priority' => -1, 'academic_class_ids' => [$class->id],
        ])->assertSessionHasErrors('priority');
        $this->assertSame(30, $subject->fresh()->priority);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolBulkActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_selected_schools_are_activated(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        $schools = collect(range(1, 3))->map(fn ($i) => School::create([
            'title' => 'School '.$i, 'address' => 'Dhaka', 'status' => 'pending',
        ]));
        $this->actingAs($admin)->get('/admin/schools')->assertOk()->assertSee('Activate Selected');
        $this->post(route('admin.schools.activate-selected'), [
            'school_ids' => $schools->take(2)->pluck('id')->all(),
        ])->assertRedirect(route('admin.schools.index'))->assertSessionHas('status', '2 school(s) activated.');
        $this->assertSame(['active', 'active', 'pending'], $schools->map(fn ($s) => $s->fresh()->status)->all());
    }

    public function test_invalid_selection_does_not_activate_any_school(): void
    {
        $admin = Admin::factory()->create(['is_admin' => true]);
        $school = School::create(['title' => 'School', 'address' => 'Dhaka', 'status' => 'pending']);
        $this->actingAs($admin)->post(route('admin.schools.activate-selected'), [
            'school_ids' => [$school->id, 999999],
        ])->assertSessionHasErrors('school_ids.1');
        $this->assertSame('pending', $school->fresh()->status);
        $this->post(route('admin.schools.activate-selected'), [])->assertSessionHasErrors('school_ids');
    }

    public function test_editor_cannot_bulk_activate_schools(): void
    {
        $editor = Admin::factory()->create(['is_admin' => true, 'admin_role' => 'content_editor']);
        $school = School::create(['title' => 'School', 'address' => 'Dhaka', 'status' => 'pending']);
        $this->actingAs($editor)->post(route('admin.schools.activate-selected'), [
            'school_ids' => [$school->id],
        ])->assertForbidden();
        $this->assertSame('pending', $school->fresh()->status);
    }
}
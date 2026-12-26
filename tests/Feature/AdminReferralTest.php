<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ReferralCredit;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_referral_accounts_and_payments(): void
    {
        $student = Student::factory()->create(['name' => 'Referral Owner']);
        $invites = Student::factory()->count(3)->create(['referred_by_id' => $student->id]);
        foreach ($invites->take(2) as $invite) {
            ReferralCredit::awardFor($invite);
        }
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        $url = '/admin/referrals/'.$student->id;
        $this->get('/admin/referrals?q='.$student->phone)->assertOk()->assertSee('Referral Owner')
            ->assertViewHas('totals', fn ($t) => $t->due == 10 && $t->successful == 2);
        $this->get($url)->assertOk()->assertSee($invites[2]->name)->assertSee('Pending');
        $payment = ['amount_taka' => 4, 'reference' => 'tx-101', 'confirmed' => '1'];
        $this->post($url.'/payments', $payment)->assertRedirect($url);
        $this->post($url.'/payments', $payment)->assertSessionHasErrors('reference');
        $this->post($url.'/payments', ['amount_taka' => 7, 'reference' => 'x'] + $payment)->assertSessionHasErrors('amount_taka');
        $this->post($url.'/payments', ['reference' => 'y', 'confirmed' => 0] + $payment)->assertSessionHasErrors('confirmed');
        $this->get($url)->assertOk()->assertSee('TX-101')->assertViewHas('due', 6);
        $this->post($url.'/payments', ['amount_taka' => 6, 'reference' => 'tx-102'] + $payment)->assertRedirect($url);
        $this->get('/admin/referrals?q=Owner')->assertViewHas('totals', fn ($t) => $t->paid == 10 && $t->due == 0 && $t->earned == 10);
        $this->assertDatabaseCount('referral_payments', 2);
        $this->actingAs($student, 'web')->get('/my-profile/referrals')->assertViewHas('referralBalance', 0);
    }

    public function test_restricted_roles_cannot_record_or_view_payments(): void
    {
        $student = Student::factory()->create();
        foreach (['content_editor', 'exam_manager'] as $role) {
            $this->actingAs(Admin::factory()->create(['admin_role' => $role]), 'admin');
            $this->get('/admin/referrals')->assertForbidden();
            $this->post("/admin/referrals/{$student->id}/payments")->assertForbidden();
        }
    }
}

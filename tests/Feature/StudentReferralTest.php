<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\Chapter;
use App\Models\CustomExam;
use App\Models\Exam;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StudentReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_learn_about_referral_rewards_and_log_in_to_get_their_link(): void
    {
        $student = Student::factory()->create(['phone' => '01700000124', 'password' => 'student-password']);
        $redirectTo = route('profile.referrals', [], false);
        $login = route('login', ['redirect_to' => $redirectTo]);

        $this->get(route('home'))->assertOk()
            ->assertSee('id="referral-program"', false)
            ->assertSee($login);

        $this->get($login)->assertOk()->assertSee('name="redirect_to"', false);
        $this->post(route('login'), [
            'phone' => $student->phone,
            'password' => 'student-password',
            'redirect_to' => $redirectTo,
        ])->assertRedirect(route('profile.referrals'));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_referral_counts_once_after_a_submitted_exam(bool $custom): void
    {
        $inviter = Student::factory()->create();
        $class = AcademicClass::create(['name' => 'Class 5']);
        $this->get(route('profile.referrals'))->assertRedirect();

        $page = $this->actingAs($inviter, 'web')->get(route('profile.referrals'))
            ->assertOk()->assertViewHas('referralCount', 0);
        $code = $page->viewData('referralCode');
        $link = $page->viewData('referralLink');
        $this->post(route('logout'))->assertRedirect();
        $this->get($link)->assertOk()->assertViewHas('referralCode', $code);

        $registration = [
            'name' => 'Invited Student',
            'phone' => '01700000123',
            'school_name' => 'Test School',
            'academic_class_id' => $class->id,
            'password' => 'student-password',
            'password_confirmation' => 'student-password',
        ];

        $this->post(route('register'), $registration + ['referral_code' => (string) Str::uuid()])
            ->assertSessionHasErrors('referral_code');
        $this->assertDatabaseMissing('students', ['phone' => $registration['phone']]);

        $this->post(route('register'), $registration + ['referral_code' => $code])
            ->assertSessionHasNoErrors()->assertRedirect(route('home'));
        $this->assertDatabaseHas('students', ['phone' => $registration['phone'], 'referred_by_id' => $inviter->id]);
        $invitee = Student::where('phone', $registration['phone'])->firstOrFail();

        $this->post(route('logout'))->assertRedirect();
        $this->post(route('register'), $registration + ['referral_code' => $code])
            ->assertSessionHasErrors('phone');

        $this->actingAs($inviter->fresh(), 'web')->get(route('profile.referrals'))
            ->assertOk()->assertViewHas('referralCode', $code)->assertViewHas('referralCount', 0)
            ->assertViewHas('referralBalance', 0);

        $subject = Subject::create(['name' => 'Math']);
        $chapter = Chapter::create(['name' => 'Numbers', 'academic_class_id' => $class->id, 'subject_id' => $subject->id]);
        $examData = [
            'title' => 'Numbers Exam',
            'academic_class_id' => $class->id,
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
        ];
        $exam = $custom ? CustomExam::create($examData + ['user_id' => $invitee->id]) : Exam::create($examData);
        $submitRoute = $custom ? 'custom-exams.submit' : 'exams.submit';

        $attempt = $exam->attempts()->create(['user_id' => $invitee->id, 'status' => 'in_progress']);
        $this->get(route('profile.referrals'))->assertOk()->assertViewHas('referralCount', 0);
        $attempt->delete();

        $this->actingAs($invitee, 'web')->post(route($submitRoute, $exam))
            ->assertSessionHasNoErrors()->assertRedirect();

        $secondExam = $custom ? Exam::create($examData) : CustomExam::create($examData + ['user_id' => $invitee->id]);
        $secondSubmitRoute = $custom ? 'exams.submit' : 'custom-exams.submit';
        $this->post(route($secondSubmitRoute, $secondExam))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('referral_credits', [
            'student_id' => $inviter->id,
            'invitee_id' => $invitee->id,
            'amount_taka' => 5,
        ]);
        $this->assertDatabaseCount('referral_credits', 1);
        $this->actingAs($inviter, 'web')->get(route('profile.referrals'))->assertOk()
            ->assertViewHas('referralCount', 1)->assertViewHas('referralBalance', 5);
        $this->get(route('profile.show'))->assertOk()->assertSee('৳5');
    }
}

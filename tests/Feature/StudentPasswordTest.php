<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudentPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function issue(): array
    {
        config(['sms.enabled' => true, 'sms.key' => 'test', 'sms.sender' => 'test']);
        Http::fake(['*' => Http::response(['response' => [['status' => 0, 'id' => 1]]])]);
        $student = Student::factory()->create(['phone' => '01700000000']);
        $this->post('/forgot-password', ['phone' => '+88'.$student->phone])->assertSessionHas('recovery');
        preg_match('/OTP: (\d{6})/', Http::recorded()->first()[0]['smstext'], $matches);

        return [$student, ['otp' => $matches[1], 'password' => 'changed123', 'password_confirmation' => 'changed123']];
    }

    public function test_reset_and_replay(): void
    {
        $this->get('/login')->assertSee('Forgot password?');
        $this->get('/bn/forgot-password')->assertOk()->assertSee('OTP পাঠান');
        [$student, $data] = $this->issue();
        $session = session('recovery');
        $this->get('/forgot-password')->assertOk()->assertSee('name="otp"', false);
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check($data['password'], $student->fresh()->password));
        $this->withSession(['recovery' => $session])->post('/reset-password', $data)->assertSessionHasErrors('otp');
    }

    public function test_attempt_limit_and_cooldown(): void
    {
        [$student, $data] = $this->issue();
        $this->post('/forgot-password', ['phone' => $student->phone])->assertSessionHasErrors('phone');
        Http::assertSentCount(1);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/reset-password', ['otp' => '000000'] + $data)->assertSessionHasErrors('otp');
        }
        $this->post('/reset-password', $data)->assertSessionHasErrors('otp');
        $this->assertSame($student->password, $student->fresh()->password);
    }

    public function test_local_gateway_failure_does_not_show_success(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config(['sms.enabled' => true, 'sms.key' => 'test', 'sms.sender' => 'test']);
        Http::fake(['*' => Http::failedConnection()]);
        Student::factory()->create(['phone' => '01700000000']);
        $this->post('/forgot-password', ['phone' => '01700000000'])
            ->assertSessionHasErrors('phone')->assertSessionMissing('recovery')->assertSessionMissing('status');
    }

    public function test_expiry(): void
    {
        [, $data] = $this->issue();
        $this->travel(6)->minutes();
        $this->post('/reset-password', $data)->assertSessionHasErrors('otp');
    }
}

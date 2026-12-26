<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class StudentPasswordController extends Controller
{
    public function send(Request $request, SmsService $sms): RedirectResponse
    {
        $input = $request->validate(['phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9][0-9]{8}$/D']]);
        $phone = substr($input['phone'], -11);
        $key = 'student-reset:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key.':hour', 5) || ! Cache::add($key.':cooldown', true, 60)) {
            return back()->withErrors(['phone' => __('reset.wait')]);
        }
        RateLimiter::hit($key.':hour', 3600);
        $student = Student::whereIn('phone', [$phone, '88'.$phone, '+88'.$phone])
            ->where('is_admin', false)->orderByRaw('case when phone = ? then 0 else 1 end', [$input['phone']])->first();
        $token = Str::random(40);
        $request->session()->put('recovery', ['phone' => $input['phone'], 'token' => $token]);
        Cache::lock($key.':lock', 10)->block(3, fn () => Cache::forget($key));
        if ($student) {
            $code = (string) random_int(100000, 999999);
            try {
                $sms->send($phone, "Shikhbo Shikhabo password reset OTP: $code. Valid for 5 minutes. Do not share this code.");
                Cache::put($key, [
                    'id' => $student->id, 'phone' => $student->phone, 'token' => $token,
                    'digest' => hash_hmac('sha256', $code, config('app.key')),
                    'remaining' => 5, 'expires' => now()->addMinutes(5),
                ], 300);
            } catch (RuntimeException $exception) {
                Log::warning('SMS Bangla password reset request failed.', ['code' => $exception->getCode()]);
                if (app()->environment('local')) {
                    $request->session()->forget('recovery');

                    return redirect(localized_route('password.request'))->withErrors(['phone' => __('reset.failed')]);
                }
            }
        }

        return redirect(localized_route('password.request'))->with('status', __('reset.sent'));
    }

    public function reset(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->only('otp', 'password', 'password_confirmation'), [
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $session = $request->session()->get('recovery');
        $key = 'student-reset:'.hash('sha256', substr($session['phone'] ?? '', -11));
        $success = Cache::lock($key.':lock', 10)->get(function () use ($key, $session, $request) {
            $entry = Cache::get($key);
            if (! $entry || $entry['expires']->isPast() || $entry['token'] !== ($session['token'] ?? null)) {
                return false;
            }
            if (! hash_equals($entry['digest'], hash_hmac('sha256', $request->input('otp'), config('app.key')))) {
                if (--$entry['remaining'] > 0) {
                    Cache::put($key, $entry, $entry['expires']);
                } else {
                    Cache::forget($key);
                }
                return false;
            }
            Cache::forget($key);

            return Student::whereKey($entry['id'])->where('phone', $entry['phone'])->where('is_admin', false)
                ->update(['password' => bcrypt($request->input('password')), 'remember_token' => Str::random(60)]) === 1;
        });
        if (! $success) {
            return back()->withErrors(['otp' => __('reset.invalid')]);
        }
        $request->session()->forget('recovery');

        return redirect(localized_route('login'))->with('status', __('reset.done'));
    }
}

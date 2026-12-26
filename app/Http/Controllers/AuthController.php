<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['loginMode' => 'student']);
    }

    public function showAdminLogin(): View
    {
        return view('auth.login', ['loginMode' => 'admin']);
    }

    public function login(Request $request): RedirectResponse
    {
        $isAdminLogin = $request->routeIs('admin.login') || $request->is('admin/login');
        $loginField = $isAdminLogin ? 'email' : 'phone';

        $rules = [
            $loginField => $isAdminLogin ? ['required', 'email'] : ['required', 'string'],
            'password' => ['required', 'string'],
            'redirect_to' => ['nullable', 'string', 'starts_with:/'],
        ];

        $request->validate($rules);

        $credentials = [
            $loginField => $request->input($loginField),
            'password' => $request->input('password'),
            'is_admin' => $isAdminLogin,
        ];

        if (! $isAdminLogin && filter_var($credentials['phone'], FILTER_VALIDATE_EMAIL)) {
            $credentials['email'] = $credentials['phone'];
            unset($credentials['phone']);
            $credentials[] = fn ($query) => $query->where(fn ($query) => $query->whereNull('phone')->orWhere('phone', ''));
        }

        $guard = $isAdminLogin ? 'admin' : 'web';
        if (! Auth::guard($guard)->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors([$loginField => 'The provided credentials do not match our records.'])
                ->onlyInput($loginField);
        }

        $request->session()->regenerate();

        $redirectTo = $request->input('redirect_to');

        if (! $isAdminLogin && $redirectTo && ! str_starts_with($redirectTo, '//') && ! str_starts_with($redirectTo, '/admin')) {
            return redirect()->to($redirectTo);
        }

        if ($isAdminLogin) {
            return redirect()->route('admin.index');
        }
        return redirect()->intended(route('home'));
    }

    public function showRegister(Request $request): View
    {
        $classes = AcademicClass::query()
            ->ordered()
            ->get();

        $schools = School::query()
            ->where('status', 'active')
            ->orderBy('title')
            ->get();

        $referralCode = $request->query('ref');

        return view('auth.register', [
            'classes' => $classes,
            'schools' => $schools,
            'referralCode' => is_string($referralCode) ? $referralCode : null,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'unique:students,phone'],
            'school_name' => ['required', 'string', 'max:255'],
            'academic_class_id' => ['required', 'exists:academic_classes,id'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'referral_code' => ['bail', 'nullable', 'uuid', 'exists:students,referral_code'],
        ], [
            'referral_code.uuid' => __('referrals.invalid'),
            'referral_code.exists' => __('referrals.invalid'),
        ]);

        $referrerId = isset($data['referral_code'])
            ? Student::query()->where('referral_code', $data['referral_code'])->value('id')
            : null;

        $schoolName = trim($data['school_name']);
        $school = School::query()
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($schoolName)])
            ->first();

        if (! $school) {
            $school = School::create([
                'title' => $schoolName,
                'address' => 'Added during student registration',
                'status' => 'pending',
            ]);
        }

        $profilePhotoPath = $request->hasFile('profile_photo')
            ? $this->storeProfilePhoto($request)
            : null;

        $user = new Student([
            'name' => $data['name'],
            'email' => $this->internalEmailForPhone($data['phone']),
            'phone' => $data['phone'],
            'school_id' => $school->id,
            'academic_class_id' => $data['academic_class_id'],
            'profile_photo_path' => $profilePhotoPath,
            'password' => $data['password'],
            'is_admin' => false,
        ]);
        $user->referred_by_id = $referrerId;
        $user->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Account created.');
    }

    public function profile(): View
    {
        return view('profile.show', [
            'referralBalance' => auth('web')->user()->referralBalance(),
        ]);
    }

    public function referrals(Request $request): View
    {
        $student = $request->user('web');
        $code = $student->referralCode();
        $credits = $student->referralCredits()->toBase()
            ->selectRaw('COUNT(*) AS referral_count, COALESCE(SUM(amount_taka), 0) AS referral_balance')
            ->first();

        $paid = $student->referralPaid();
        return view('profile.referrals', [
            'referralPaid' => $paid,
            'referralCode' => $code,
            'referralLink' => route('register', ['ref' => $code]),
            'referralCount' => (int) $credits->referral_count,
            'referralBalance' => (int) $credits->referral_balance - $paid,
        ]);
    }

    public function editProfile(): View
    {
        $classes = AcademicClass::query()
            ->ordered()
            ->get();

        $schools = School::query()
            ->where('status', 'active')
            ->orderBy('title')
            ->get();

        return view('profile.edit', compact('classes', 'schools'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('students', 'phone')->ignore($user->id)],
            'school_name' => ['nullable', 'string', 'max:255'],
            'academic_class_id' => ['nullable', 'exists:academic_classes,id'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $schoolId = null;
        $schoolName = trim($data['school_name'] ?? '');

        if ($schoolName !== '') {
            $school = School::query()
                ->whereRaw('LOWER(title) = ?', [mb_strtolower($schoolName)])
                ->first();

            if (! $school) {
                $school = School::create([
                    'title' => $schoolName,
                    'address' => 'Added during profile update',
                    'status' => 'pending',
                ]);
            }

            $schoolId = $school->id;
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) {
                $this->deleteProfilePhoto($user->profile_photo_path);
            }

            $user->profile_photo_path = $this->storeProfilePhoto($request);
        }

        $user->fill([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'school_id' => $schoolId,
            'academic_class_id' => $data['academic_class_id'] ?? null,
        ])->save();

        return back()->with('status', 'Profile updated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $isAdmin = $request->routeIs('admin.logout');
        $redirectRoute = $isAdmin ? 'admin.login' : 'home';
        Auth::guard($isAdmin ? 'admin' : 'web')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route($redirectRoute)->with('status', 'You are logged out.');
    }

    private function storeProfilePhoto(Request $request): string
    {
        $file = $request->file('profile_photo');
        $directory = $this->webRootPath('uploads/profile-photos');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return 'uploads/profile-photos/' . $filename;
    }

    private function deleteProfilePhoto(string $path): void
    {
        if (! str_starts_with($path, 'uploads/profile-photos/')) {
            return;
        }

        $fullPath = $this->webRootPath($path);

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    private function internalEmailForPhone(string $phone): string
    {
        return Str::slug($phone) . '-' . Str::lower(Str::random(8)) . '@mobile.local';
    }

    private function webRootPath(string $path = ''): string
    {
        $documentRoot = request()->server('DOCUMENT_ROOT');
        $root = is_string($documentRoot) && is_dir($documentRoot)
            ? $documentRoot
            : public_path();

        return rtrim($root, DIRECTORY_SEPARATOR) . ($path ? DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path) : '');
    }
}

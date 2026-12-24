<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentPasswordController;
use App\Http\Controllers\AcademicStructureController;
use App\Http\Controllers\AdminBlogController;
use App\Http\Controllers\AdminCustomResultController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminGiftRecipientController;
use App\Http\Controllers\AdminResultController;
use App\Http\Controllers\AdminSchoolController;
use App\Http\Controllers\AdminStudentController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ClassExamController;
use App\Http\Controllers\CustomExamController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamAttemptController;
use App\Http\Controllers\QuestionController;
use App\Models\AcademicClass;
use App\Models\Blog;
use App\Models\Exam;
use App\Models\GiftAward;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function () {
    return response(implode("\n", [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /login',
        'Disallow: /register',
        'Disallow: /my-profile',
        'Disallow: /my-results',
        'Disallow: /exam-attempts',
        'Disallow: /custom-exams',
        'Disallow: /custom-exam-attempts',
        'Disallow: /bn/login',
        'Disallow: /bn/register',
        'Disallow: /bn/my-profile',
        'Disallow: /bn/my-results',
        'Disallow: /bn/exam-attempts',
        'Disallow: /bn/custom-exams',
        'Disallow: /bn/custom-exam-attempts',
        '',
        'Sitemap: ' . url('/sitemap.xml'),
    ]), 200)->header('Content-Type', 'text/plain');
})->name('robots');

Route::get('/sitemap.xml', function () {
    // Indexable guest pages only — never auth, admin, login/register, or private results.
    $publicUrls = collect([
        ['name' => 'home', 'params' => [], 'priority' => '1.0', 'lastmod' => null],
        ['name' => 'exams.directory', 'params' => [], 'priority' => '0.9', 'lastmod' => null],
        ['name' => 'blog.index', 'params' => [], 'priority' => '0.8', 'lastmod' => null],
        ['name' => 'how-to-take-bd-model-test-online', 'params' => [], 'priority' => '0.8', 'lastmod' => null],
        ['name' => 'about-us', 'params' => [], 'priority' => '0.7', 'lastmod' => null],
        ['name' => 'contact-us', 'params' => [], 'priority' => '0.7', 'lastmod' => null],
        ['name' => 'privacy-policy', 'params' => [], 'priority' => '0.5', 'lastmod' => null],
    ])->merge(
        AcademicClass::query()
            ->whereHas('exams')
            ->orderBy('name')
            ->get()
            ->map(fn (AcademicClass $class) => [
                'name' => 'classes.exams',
                'params' => ['classSlug' => $class->slug],
                'priority' => '0.6',
                'lastmod' => $class->updated_at?->toAtomString(),
            ])
    )->merge(
        Exam::query()
            ->whereHas('questions')
            ->where('study_guide->published', true)
            ->latest('updated_at')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Exam $exam) => [
                'name' => 'exams.show',
                'params' => ['examSlug' => $exam->slug],
                'priority' => '0.8',
                'lastmod' => $exam->updated_at?->toAtomString(),
            ])
    )->merge(
        Blog::query()
            ->published()
            ->latest('published_at')
            ->get(['id', 'slug', 'published_at', 'updated_at'])
            ->map(fn (Blog $blog) => [
                'name' => 'blog.show',
                'params' => ['blog' => $blog->slug],
                'priority' => '0.7',
                'lastmod' => ($blog->updated_at ?? $blog->published_at)?->toAtomString(),
            ])
    );

    $items = $publicUrls->flatMap(function (array $url) {
        return collect(['en', 'bn'])->map(function (string $locale) use ($url) {
            $lines = [
                '  <url>',
                '    <loc>'.e(localized_route($url['name'], $url['params'], $locale)).'</loc>',
            ];

            if ($url['lastmod']) {
                $lines[] = '    <lastmod>'.e($url['lastmod']).'</lastmod>';
            }

            $lines[] = '    <changefreq>weekly</changefreq>';
            $lines[] = '    <priority>'.e($url['priority']).'</priority>';
            $lines[] = '  </url>';

            return implode("\n", $lines);
        });
    })->implode("\n");

    $xml = implode("\n", [
        '<?xml version="1.0" encoding="UTF-8"?>',
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        $items,
        '</urlset>',
    ]);

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('sitemap');

$localizedRoutes = function () {
    Route::get('/', function () {
        $examRelations = ['academicClass', 'subject', 'chapter', 'questions'];

        if (auth()->check() && ! auth()->user()->is_admin) {
            $examRelations['attempts'] = fn ($query) => $query
                ->where('user_id', auth()->id())
                ->latest('submitted_at')
                ->latest();
        }

        $exams = Exam::query()
            ->with($examRelations)
            ->when(auth()->check() && ! auth()->user()->is_admin, function ($query) {
                $query->where('academic_class_id', auth()->user()->academic_class_id);
            })
            ->latest()
            ->get();

        $exams = Exam::sortByChapter($exams);

        $examsByClass = $exams
            ->whereNotNull('academic_class_id')
            ->groupBy('academic_class_id')
            ->sortBy([
                fn ($left, $right) => ($left->first()->academicClass?->priority ?? 0) <=> ($right->first()->academicClass?->priority ?? 0),
                fn ($left, $right) => strcmp($left->first()->academicClass?->name ?? '', $right->first()->academicClass?->name ?? ''),
                fn ($left, $right) => $left->first()->academic_class_id <=> $right->first()->academic_class_id,
            ]);

        $subjectCount = $exams
            ->whereNotNull('subject_id')
            ->pluck('subject_id')
            ->unique()
            ->count();

        $givenGiftAwards = GiftAward::query()
            ->with(['attempt.user.academicClass', 'attempt.user.school', 'attempt.exam.attempts'])
            ->whereHas('attempt.user')
            ->where('status', 'given')
            ->latest('given_at')
            ->orderByDesc('id')
            ->lazy()
            ->filter(function (GiftAward $award) {
                $positions = \App\Models\ExamAttempt::giftPositions($award->attempt->exam->attempts);

                return $positions[$award->exam_attempt_id] === 1;
            })
            ->take(12)
            ->collect();

        return view('welcome', compact('exams', 'examsByClass', 'subjectCount', 'givenGiftAwards'));
    })->name('home');

    Route::get('/exams', [ClassExamController::class, 'directory'])->name('exams.directory');

    Route::get('/classes/{classSlug}/exams', [ClassExamController::class, 'index'])
        ->where('classSlug', '[A-Za-z0-9\-]+')
        ->name('classes.exams');

    Route::get('/classes/{academicClass}/{slug}/exams', function (AcademicClass $academicClass) {
        return redirect()->route('classes.exams', $academicClass->slug, 301);
    })->whereNumber('academicClass')->where('slug', '[A-Za-z0-9\-]+');

    Route::get('/classes/{academicClass}/exams', function (AcademicClass $academicClass) {
        return redirect()->route('classes.exams', $academicClass->slug, 301);
    })->whereNumber('academicClass');

    Route::view('/privacy-policy', 'pages.privacy-policy')->name('privacy-policy');
    Route::view('/about-us', 'pages.about-us')->name('about-us');
    Route::view('/contact-us', 'pages.contact-us')->name('contact-us');
    Route::view('/how-to-take-bd-model-test-online', 'pages.how-to-take-bd-model-test-online')->name('how-to-take-bd-model-test-online');
    Route::get('/how-to-give-a-model-test', function () {
        return redirect()->route('how-to-take-bd-model-test-online', status: 301);
    });

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{blog}', [BlogController::class, 'show'])
        ->where('blog', '[A-Za-z0-9\-]+')
        ->name('blog.show');

    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
        Route::view('/forgot-password', 'auth.forgot')->name('password.request');
        Route::post('/forgot-password', [StudentPasswordController::class, 'send'])->middleware('throttle:10,10')->name('password.send');
        Route::post('/reset-password', [StudentPasswordController::class, 'reset'])->middleware('throttle:20,10')->name('password.reset');
        Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class, 'register']);
    });

    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:web')->name('logout');

    Route::middleware('auth:web')->group(function () {
        Route::get('/my-profile', [AuthController::class, 'profile'])->name('profile.show');
        Route::get('/my-profile/referrals', [AuthController::class, 'referrals'])->name('profile.referrals');
        Route::get('/my-profile/edit', [AuthController::class, 'editProfile'])->name('profile.edit');
        Route::patch('/my-profile', [AuthController::class, 'updateProfile'])->name('profile.update');
        Route::get('/custom-exams/create', [CustomExamController::class, 'create'])->name('custom-exams.create');
        Route::post('/custom-exams', [CustomExamController::class, 'store'])->name('custom-exams.store');
        Route::get('/custom-exams/chapters/options', [CustomExamController::class, 'chapterOptions'])->name('custom-exams.chapters.options');
        Route::get('/custom-exams/questions/count', [CustomExamController::class, 'questionCount'])->name('custom-exams.questions.count');
        Route::get('/custom-exams/results', [CustomExamController::class, 'results'])->name('custom-exams.results');
        Route::get('/custom-exams/{customExam}', [CustomExamController::class, 'show'])->name('custom-exams.show');
        Route::post('/custom-exams/{customExam}/submit', [CustomExamController::class, 'submit'])->name('custom-exams.submit');
        Route::get('/custom-exam-attempts/{attempt}', [CustomExamController::class, 'result'])->name('custom-exam-attempts.result');
        Route::get('/my-results', [ExamAttemptController::class, 'myResults'])->name('exam-attempts.index');
        Route::get('/exams/{exam}/results', [ExamAttemptController::class, 'allResults'])->name('exams.results');
        Route::post('/exams/{exam}/submit', [ExamAttemptController::class, 'submit'])->name('exams.submit');
        Route::get('/exam-attempts/{attempt}', [ExamAttemptController::class, 'result'])->name('exam-attempts.result');
    });

    Route::get('/exams/{exam}', function (string $exam) {
        if (\App\Routing\ExamUrls::enabled()) {
            $record = Exam::findOrFail($exam);
            return redirect()->route('exams.show', ['examSlug' => $record->slug] + request()->query(), 301);
        }
        $exam = (new Exam)->resolveRouteBinding($exam) ?? abort(404);
        return redirect()->route('exams.show', $exam->slug, 301);
    })->whereNumber('exam');

    Route::get('/exams/{examSlug}', [ExamAttemptController::class, 'show'])
        ->where('examSlug', '[A-Za-z0-9\-]+')
        ->name('exams.show');
};

// English (default) — no URL prefix
$localizedRoutes();

// Bangla — /bn prefix (route names become bn.*)
Route::prefix('bn')->as('bn.')->group($localizedRoutes);

Route::middleware('guest:admin')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login']);
});

Route::middleware('admin')->group(function () {
    Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
    Route::patch('/admin/profile/password', [\App\Http\Controllers\AdminProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('admin.profile.password.update');
    Route::get('/admin/profile', [\App\Http\Controllers\AdminProfileController::class, 'show'])->name('admin.profile.show');
    Route::patch('/admin/profile', [\App\Http\Controllers\AdminProfileController::class, 'update'])->name('admin.profile.update');
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.index');
    Route::get('/admin/questions/create', [QuestionController::class, 'create'])->name('admin.questions.create');
    Route::get('/admin/exams', [ExamController::class, 'index'])->name('admin.exams.index');
    Route::get('/admin/exams/{exam}/guide', [ExamController::class, 'guide'])->name('admin.exams.guide');
    Route::put('/admin/exams/{exam}/guide', [ExamController::class, 'saveGuide'])->name('admin.exams.guide.save');
    Route::get('/admin/exams/data', [ExamController::class, 'data'])->name('admin.exams.data');
    Route::get('/admin/exams/questions/options', [ExamController::class, 'questionOptions'])->name('admin.exams.questions.options');
    Route::get('/admin/exams/{exam}/edit-data', [ExamController::class, 'editData'])->name('admin.exams.edit-data');
    Route::get('/admin/exams/{exam}/results', [AdminResultController::class, 'exam'])->name('admin.exams.results');
    Route::get('/admin/results', [AdminResultController::class, 'index'])->name('admin.results.index');
    Route::get('/admin/results/{attempt}', [ExamAttemptController::class, 'result'])->name('admin.results.show');
    Route::get('/admin/custom-results', [AdminCustomResultController::class, 'index'])->name('admin.custom-results.index');
    Route::get('/admin/custom-results/{attempt}', [CustomExamController::class, 'result'])->name('admin.custom-results.show');
    Route::get('/admin/gift-recipients', [AdminGiftRecipientController::class, 'index'])->name('admin.gift-recipients.index');
    Route::patch('/admin/gift-recipients/{attempt}/given', [AdminGiftRecipientController::class, 'markGiven'])->name('admin.gift-recipients.given');
    Route::get('/admin/students', [AdminStudentController::class, 'index'])->name('admin.students.index');
    Route::prefix('admin/referrals')->name('admin.referrals.')->controller(\App\Http\Controllers\AdminReferralController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{student}', 'show')->name('show');
        Route::post('/{student}/payments', 'store')->name('payments.store');
    });
    Route::get('/admin/students/data', [AdminStudentController::class, 'data'])->name('admin.students.data');
    Route::patch('/admin/students/{student}/password', [AdminStudentController::class, 'updatePassword'])->name('admin.students.password.update');
    Route::middleware('super_admin')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::get('/admin/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::patch('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role.update');
    });
    Route::get('/admin/schools', [AdminSchoolController::class, 'index'])->name('admin.schools.index');
    Route::post('/admin/schools', [AdminSchoolController::class, 'store'])->name('admin.schools.store');
    Route::post('/admin/schools/activate-selected', [AdminSchoolController::class, 'activateSelected'])->name('admin.schools.activate-selected');
    Route::patch('/admin/schools/{school}', [AdminSchoolController::class, 'update'])->name('admin.schools.update');
    Route::delete('/admin/schools/{school}', [AdminSchoolController::class, 'destroy'])->name('admin.schools.destroy');
    Route::get('/admin/blogs', [AdminBlogController::class, 'index'])->name('admin.blogs.index');
    Route::get('/admin/blogs/create', [AdminBlogController::class, 'create'])->name('admin.blogs.create');
    Route::post('/admin/blogs', [AdminBlogController::class, 'store'])->name('admin.blogs.store');
    Route::get('/admin/blogs/{blog}/edit', [AdminBlogController::class, 'edit'])->name('admin.blogs.edit');
    Route::patch('/admin/blogs/{blog}', [AdminBlogController::class, 'update'])->name('admin.blogs.update');
    Route::delete('/admin/blogs/{blog}', [AdminBlogController::class, 'destroy'])->name('admin.blogs.destroy');
    Route::redirect('/admin/academic', '/admin/academic/classes')->name('admin.academic.index');
    Route::get('/admin/academic/classes', [AcademicStructureController::class, 'classes'])->name('admin.academic.classes');
    Route::patch('/admin/academic/{type}/{id}/priority', [AcademicStructureController::class, 'updatePriority'])
        ->whereIn('type', ['classes', 'subjects', 'chapters'])
        ->whereNumber('id')
        ->name('admin.academic.priority.update');
    Route::get('/admin/academic/subjects', [AcademicStructureController::class, 'subjects'])->name('admin.academic.subjects');
    Route::get('/admin/academic/chapters/options', [AcademicStructureController::class, 'chapterOptions'])->name('admin.academic.chapters.options');
    Route::get('/admin/academic/chapters', [AcademicStructureController::class, 'chapters'])->name('admin.academic.chapters');
    Route::post('/admin/classes', [AcademicStructureController::class, 'storeClass'])->name('admin.classes.store');
    Route::patch('/admin/classes/{academicClass}', [AcademicStructureController::class, 'updateClass'])->name('admin.classes.update');
    Route::delete('/admin/classes/{academicClass}', [AcademicStructureController::class, 'destroyClass'])->name('admin.classes.destroy');
    Route::post('/admin/subjects', [AcademicStructureController::class, 'storeSubject'])->name('admin.subjects.store');
    Route::patch('/admin/subjects/{subject}', [AcademicStructureController::class, 'updateSubject'])->name('admin.subjects.update');
    Route::delete('/admin/subjects/{subject}', [AcademicStructureController::class, 'destroySubject'])->name('admin.subjects.destroy');
    Route::post('/admin/chapters', [AcademicStructureController::class, 'storeChapter'])->name('admin.chapters.store');
    Route::patch('/admin/chapters/{chapter}', [AcademicStructureController::class, 'updateChapter'])->name('admin.chapters.update');
    Route::delete('/admin/chapters/{chapter}', [AcademicStructureController::class, 'destroyChapter'])->name('admin.chapters.destroy');

    Route::post('/questions', [QuestionController::class, 'storeStandalone'])->name('questions.standalone.store');
    Route::post('/questions/bulk', [QuestionController::class, 'storeBulk'])->name('questions.bulk.store');
    Route::patch('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
    Route::patch('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
    Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
});

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Exam extends Model
{
    use \App\Models\Concerns\HasExamChapters;

    protected $with = ['chapters'];

    public function scopeVisibleToAdmin(\Illuminate\Database\Eloquent\Builder $query, Admin $user): void
    {
        if ($user->adminRole() === 'exam_manager') {
            $query->where('exams.created_by', $user->id);
        }
    }

    public function accessibleByAdmin(Admin $user): bool
    {
        return $user->is_admin && ($user->adminRole() !== 'exam_manager'
            || ($this->created_by !== null && (int) $this->created_by === (int) $user->id));
    }

    protected $fillable = [
        'created_by',
        'academic_class_id',
        'subject_id',
        'chapter_id',
        'title',
        'slug',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'first_prize',
        'second_prize',
        'third_prize',
    ];

    protected static function booted(): void
    {
        static::saving(function (Exam $exam) {
            if ($exam->isDirty('title') || blank($exam->slug)) {
                $exam->slug = static::uniqueSlugFor($exam->title, $exam->id);
            }
        });
    }

    public static function uniqueSlugFor(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $base = $base !== '' ? $base : 'exam';
        $slug = $base;
        $suffix = 2;

        while (
            static::query()
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public static function findBySlug(string $slug): ?self
    {
        if (is_numeric($slug)) {
            return static::query()->whereKey($slug)->first();
        }

        return static::query()->where('slug', $slug)->first();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'duration_minutes' => 'integer',
            'study_guide' => 'array',
        ];
    }

    public function scheduleStatus(): string
    {
        $today = today();

        if ($this->starts_at && $this->starts_at->gt($today)) {
            return 'upcoming';
        }

        // Past deadline still counts as available so students can practise.
        return 'running';
    }

    public function isRunning(): bool
    {
        return $this->scheduleStatus() === 'running';
    }

    public function isCurrentlyRunning(): bool
    {
        $today = today();

        return (! $this->starts_at || $this->starts_at->lte($today))
            && (! $this->ends_at || $this->ends_at->gte($today));
    }

    /**
     * @param  \Illuminate\Support\Collection<int, self>  $exams
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function sortByChapter($exams)
    {
        return $exams->sortBy(function (self $exam) {
            $chapterNo = (string) ($exam->chapter?->chapter_no ?? '');
            $chapterDigits = preg_replace('/\D+/', '', $chapterNo) ?: '999999';

            return sprintf(
                '%010d|%s|%010d|%06d|%s|%s|%s',
                $exam->subject?->priority ?? 0,
                mb_strtolower($exam->subject?->name ?? ''),
                $exam->chapter?->priority ?? 0,
                (int) $chapterDigits,
                mb_strtolower($chapterNo),
                mb_strtolower($exam->chapter?->name ?? ''),
                mb_strtolower($exam->title)
            );
        })->values();
    }

    public function prizeForPosition(int $position): ?string
    {
        return match ($position) {
            1 => $this->first_prize,
            2 => $this->second_prize,
            3 => $this->third_prize,
            default => null,
        };
    }

    public function hasPrizes(): bool
    {
        return (bool) ($this->first_prize || $this->second_prize || $this->third_prize);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class)->withTimestamps();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}

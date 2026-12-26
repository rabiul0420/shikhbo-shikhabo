<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class ExamAttempt extends Model
{
    protected $fillable = [
        'exam_id',
        'user_id',
        'admin_id',
        'status',
        'score',
        'total_marks',
        'started_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'user_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAttemptAnswer::class);
    }

    public function giftAward(): HasOne
    {
        return $this->hasOne(GiftAward::class);
    }

    public static function giftPositions(Collection $attempts): array
    {
        return $attempts->sortBy([
            ['score', 'desc'],
            fn (self $first, self $second) => ($first->submitted_at?->getTimestamp() ?? PHP_INT_MAX)
                <=> ($second->submitted_at?->getTimestamp() ?? PHP_INT_MAX),
            ['id', 'asc'],
        ])->values()->mapWithKeys(fn (self $attempt, int $index) => [$attempt->id => $index + 1])->all();
    }
}

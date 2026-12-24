<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Student extends User
{
    protected $table = 'students';
    protected $attributes = ['is_admin' => false, 'is_super_admin' => false];

    public function referralCode(): string
    {
        if ($this->referral_code === null) {
            static::query()->whereKey($this->getKey())->whereNull('referral_code')
                ->update(['referral_code' => (string) Str::uuid()]);
            $this->refresh();
        }

        return $this->referral_code;
    }

    public function referralCredits(): HasMany
    {
        return $this->hasMany(ReferralCredit::class);
    }

    public function referralPaid(): int
    {
        return (int) \Illuminate\Support\Facades\DB::table('referral_payments')
            ->where('student_id', $this->id)->sum('amount_taka');
    }

    public function referralBalance(): int
    {
        return (int) $this->referralCredits()->sum('amount_taka') - $this->referralPaid();
    }

    protected static function newFactory(): StudentFactory
    {
        return StudentFactory::new();
    }
}

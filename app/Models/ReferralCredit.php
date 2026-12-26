<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralCredit extends Model
{
    public const AMOUNT_TAKA = 5;

    public static function awardFor(Student $invitee): void
    {
        if ($invitee->referred_by_id === null) {
            return;
        }

        static::query()->toBase()->upsert([
            'invitee_id' => $invitee->id,
            'student_id' => $invitee->referred_by_id,
            'amount_taka' => self::AMOUNT_TAKA,
            'created_at' => now(),
        ], ['invitee_id'], ['invitee_id']);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            // Keep the earned credit if the invited account is later deleted.
            $table->unsignedBigInteger('invitee_id')->unique();
            $table->unsignedInteger('amount_taka');
            $table->timestamp('created_at');
        });

        $attempts = fn (Builder $query, string $table) => $query->selectRaw('1')
            ->from($table)
            ->whereColumn('user_id', 'students.id')
            ->whereIn('status', ['submitted', 'graded'])
            ->whereNotNull('submitted_at');

        $hasCustomExams = Schema::hasTable('custom_exam_attempts');

        DB::table('referral_credits')->insertUsing(
            ['student_id', 'invitee_id', 'amount_taka', 'created_at'],
            DB::table('students')
                ->select('referred_by_id', 'id')
                ->selectRaw('5, ?', [now()])
                ->whereNotNull('referred_by_id')
                ->where(function (Builder $query) use ($attempts, $hasCustomExams) {
                    $query->whereExists(fn (Builder $exam) => $attempts($exam, 'exam_attempts'));

                    if ($hasCustomExams) {
                        $query->orWhereExists(fn (Builder $exam) => $attempts($exam, 'custom_exam_attempts'));
                    }
                })
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_credits');
    }
};

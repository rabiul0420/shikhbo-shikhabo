<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['exams' => 'chapter_exam', 'custom_exams' => 'chapter_custom_exam'] as $source => $pivot) {
            $key = $source === 'exams' ? 'exam_id' : 'custom_exam_id';
            Schema::create($pivot, function (Blueprint $table) use ($source, $key) {
                $table->foreignId($key)->constrained($source)->cascadeOnDelete();
                $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
                $table->primary([$key, 'chapter_id']);
            });
            DB::table($source)->orderBy('id')->chunkById(500, function ($exams) use ($pivot, $key) {
                $rows = $exams->filter(fn ($exam) => $exam->chapter_id !== null)
                    ->map(fn ($exam) => [$key => $exam->id, 'chapter_id' => $exam->chapter_id])->all();
                if ($rows) {
                    DB::table($pivot)->insert($rows);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_custom_exam');
        Schema::dropIfExists('chapter_exam');
    }
};

<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamChapters
{
    public static function rules(Request $request, mixed $classId): array
    {
        // Accept existing single-chapter clients as well as the multi-select forms.
        if (! $request->has('chapter_ids') && $request->filled('chapter_id')) {
            $request->merge(['chapter_ids' => [$request->input('chapter_id')]]);
        }

        return [
            'chapter_ids' => ['required', 'array', 'list', 'min:1'],
            'chapter_ids.*' => ['required', 'integer', 'distinct', Rule::exists('chapters', 'id')
                ->where('academic_class_id', $classId)->where('subject_id', $request->input('subject_id'))],
        ];
    }
}

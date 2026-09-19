<?php

namespace App\Models\Concerns;

use App\Models\Chapter;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasExamChapters
{
    public function chapters(): BelongsToMany
    {
        return $this->belongsToMany(Chapter::class)->orderBy('chapter_no')->orderBy('chapters.id');
    }

    public function getChapterNamesAttribute(): string
    {
        return $this->chapters->isNotEmpty()
            ? $this->chapters->pluck('display_name')->implode(', ')
            : ($this->chapter?->display_name ?? '-');
    }

    public function selectedChapterIds(): array
    {
        return $this->chapters->isNotEmpty() ? $this->chapters->modelKeys() : [$this->chapter_id];
    }
}

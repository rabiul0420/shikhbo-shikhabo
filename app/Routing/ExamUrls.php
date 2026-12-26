<?php

namespace App\Routing;

final class ExamUrls
{
    public static function enabled(): bool
    {
        return in_array(request()->getHost(), ['shikhbo-shikhabo.com', 'www.shikhbo-shikhabo.com'], true);
    }

    public static function aliases(): array
    {
        static $aliases;
        return $aliases ??= require __DIR__.'/exam-slugs.php';
    }

    public static function stored(string $slug): string
    {
        static $reverse;
        $reverse ??= array_flip(self::aliases());
        return $reverse[$slug] ?? $slug;
    }
}

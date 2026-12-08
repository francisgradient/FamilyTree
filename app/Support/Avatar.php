<?php

namespace App\Support;

use Illuminate\Support\Str;

class Avatar
{
    public static function initials(?string $name): string
    {
        $parts = collect(preg_split('/\s+/', trim((string) $name)))->filter()->values();

        return match (true) {
            $parts->isEmpty() => '?',
            $parts->count() === 1 => Str::upper(Str::substr($parts[0], 0, 2)),
            default => Str::upper(Str::substr($parts->first(), 0, 1).Str::substr($parts->last(), 0, 1)),
        };
    }

    public static function classes(?string $gender): string
    {
        return match ($gender) {
            'female' => 'bg-yellow-400 text-black border-black',
            'male' => 'bg-black text-yellow-400 border-black dark:bg-white dark:text-black dark:border-white',
            default => 'bg-neutral-200 text-black border-black dark:bg-neutral-800 dark:text-yellow-400 dark:border-neutral-600',
        };
    }
}

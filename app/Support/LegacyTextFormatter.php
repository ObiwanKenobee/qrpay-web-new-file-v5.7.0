<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Small, deterministic text helpers extracted from the Composer-autoloaded
 * global helper file. Global functions remain as compatibility adapters.
 */
final class LegacyTextFormatter
{
    /**
     * Remove ordinary ASCII spaces only.
     *
     * This deliberately preserves the legacy behavior: tabs, newlines and
     * other whitespace characters are not normalized.
     */
    public static function removeSpaces($value)
    {
        return str_replace(' ', "", $value);
    }

    /**
     * Apply Laravel's existing text truncation behavior.
     */
    public static function limit($value, $length = 120)
    {
        return Str::limit($value, $length);
    }

    /**
     * Concatenate the first byte of each space-separated word.
     *
     * This intentionally retains the legacy implementation semantics while
     * callers are migrated and characterized.
     */
    public static function initials($sentence)
    {
        $words = explode(" ", $sentence);
        $firstChars = "";

        foreach ($words as $word) {
            $firstChars .= substr($word, 0, 1);
        }

        return $firstChars;
    }
}

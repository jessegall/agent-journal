<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Options\Option;

/**
 * Writes paths the way they are compared, so another spelling of the same file is told as that file; the program in Rust
 * does the same.
 */
final class ComparablePath
{
    /**
     * The letters a Mac opens a file of plain letters by, each with those letters.
     */
    private const array SPELLINGS = [
        'ſ' => 's',
        'ß' => 'ss',
        'ﬀ' => 'ff',
        'ﬁ' => 'fi',
        'ﬂ' => 'fl',
        'ﬃ' => 'ffi',
        'ﬄ' => 'ffl',
        'ﬅ' => 'st',
        'ﬆ' => 'st',
    ];

    /**
     * The path with its steps worked out, in small letters, each special letter as the plain ones it opens.
     */
    public static function of(string $path): string
    {
        $steps = [];

        foreach (explode('/', $path) as $step) {
            if ($step === '..') {
                array_pop($steps);

                continue;
            }

            if (Option::fromValue($step)->isDefined() && $step !== '.') {
                $steps[] = $step;
            }
        }

        $joined = implode('/', $steps);
        $resolved = str_starts_with($path, '/') ? "/{$joined}" : $joined;

        return self::folded($resolved);
    }

    /**
     * The text in small letters, each special letter as the plain ones it opens.
     */
    public static function folded(string $text): string
    {
        return strtr(mb_strtolower($text), self::SPELLINGS);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Illuminate\Support\Str;

/**
 * Says what lets the output of a command stream, with the flag of the program it runs where that is known.
 */
final readonly class OutputStreamingPrompt
{
    /**
     * The hint for each pattern a command matches, the one that keeps output back the most first.
     */
    private const array HINTS = [
        '/(?<![0-9&])>(?!&)|\btee\b/' => 'redirect',
        '/\|\s*(grep|sed)\b/' => 'filter',
        '/\|\s*(tail|head|sort)\b/' => 'tail',
        '/\bphpunit\b|\bartisan test\b/' => 'phpunit',
        '/\bpytest\b/' => 'pytest',
        '/\bjest\b/' => 'jest',
        '/\bgo test\b/' => 'go',
        '/\bdotnet test\b/' => 'dotnet',
        '/\bmvn\b/' => 'maven',
        '/\bcargo test\b/' => 'cargo',
        '/\bpython[0-9.]*\b/' => 'python',
    ];

    /**
     * What to do with the command next time, in words.
     */
    public static function promptHintOf(string $command): string
    {
        foreach (self::HINTS as $pattern => $hint) {
            if (Str::isMatch($pattern, $command)) {
                return __("agents.prompts.process_silent.{$hint}");
            }
        }

        return __('agents.prompts.process_silent.other');
    }
}

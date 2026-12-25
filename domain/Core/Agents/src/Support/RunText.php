<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Shell\Parsing\Dto\ShellLine;

/**
 * The text of a line that runs, for what has to be found in a loop or a block, which the reader does not split.
 */
final readonly class RunText
{
    /**
     * A here document with its text, a text in quotes and a comment: what a line holds without running it. It never tries a
     * text in quotes a second time, as PHP gives up on a long one otherwise.
     */
    private const string UNRUN_TEXT = '/<<-?\s*([\'"]?)(\w+)\1.*?^\s*\2$|\'[^\']*+\''
        .'|"[^"\\\\]*+(?:\\\\.[^"\\\\]*+)*+"|(?<=\s)#[^\n]*+/ms';

    /**
     * The line with an underscore for every text it only holds, or the whole line when PHP gives up on it, so nothing that
     * runs is ever missed.
     */
    public static function of(ShellLine $line): string
    {
        return preg_replace(self::UNRUN_TEXT, '_', $line->source) ?? $line->source;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use RuntimeException;

/**
 * A script that does not read as the script language, with the line it stopped at and why.
 */
final class ScriptSyntaxError extends RuntimeException
{
    private function __construct(public readonly int $scriptLine, public readonly string $reason)
    {
        parent::__construct(__('scripts.language.syntax_error', ['script_line' => $scriptLine, 'reason' => $reason]));
    }

    /**
     * The error for the reason at the script line.
     */
    public static function at(int $line, string $reason): self
    {
        return new self($line, $reason);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Shell;

/**
 * Names the end of a process, for the notice of it and for the mark that its agent was shown it.
 */
final readonly class ProcessEndKey
{
    /**
     * The key of the end of the process.
     */
    public static function of(string $processId): string
    {
        return "process-end:{$processId}";
    }
}

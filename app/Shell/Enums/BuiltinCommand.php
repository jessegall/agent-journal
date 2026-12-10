<?php

declare(strict_types=1);

namespace App\Shell\Enums;

use App\Bus\Contracts\Pipe;

/**
 * A shell builtin the supervisor runs itself, and the pipe that runs it.
 *
 * @deprecated
 */
enum BuiltinCommand: string
{
    case ChangeFolder = 'cd';
    case PrintWorkingFolder = 'pwd';
    case True = 'true';
    case NoOperation = ':';
    case False = 'false';
    case Export = 'export';
    case Unset = 'unset';
    case Echo = 'echo';
    case Printf = 'printf';

    /**
     * Whether the builtin prints its words, so a run that sends them to a file is a real command and not a builtin.
     */
    public function printsWords(): bool
    {
        return match ($this) {
            self::Echo, self::Printf => true,
            default => false,
        };
    }
}

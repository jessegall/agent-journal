<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

/**
 * The shell a line is written for.
 */
enum ShellDialect: string
{
    case Bash = 'bash';
    case Zsh = 'zsh';
    case Sh = 'sh';

    /**
     * Whether the shell reads <(...) and >(...) as a process substitution.
     */
    public function hasProcessSubstitution(): bool
    {
        return $this !== self::Sh;
    }
}

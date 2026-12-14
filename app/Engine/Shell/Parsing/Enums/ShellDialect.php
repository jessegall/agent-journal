<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The shell a line is written for.
 */
enum ShellDialect: string
{
    use ComparesSelf;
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

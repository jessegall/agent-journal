<?php

declare(strict_types=1);

namespace App\Processes\Enums;

/**
 * @deprecated
 */
enum ShellDialect: string
{
    case Bash = 'bash';
    case Zsh = 'zsh';
    case Sh = 'sh';
}

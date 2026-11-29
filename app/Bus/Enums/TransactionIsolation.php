<?php

declare(strict_types=1);

namespace App\Bus\Enums;

use App\Bus\CommandCall;

/**
 * The isolation a command transaction runs in, as the database names it.
 */
enum TransactionIsolation: string
{
    case ReadCommitted = 'read committed';
    case RepeatableRead = 'repeatable read';

    public static function neededBy(CommandCall $call): self
    {
        return $call->isRepeatableReadNeeded() ? self::RepeatableRead : self::ReadCommitted;
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Enums;

use App\Deprecated\Bus\CommandCall;

/**
 * The isolation a command transaction runs in, as the database names it.
 *
 * @deprecated
 */
enum TransactionIsolation: string
{
    case ReadCommitted = 'read committed';
    case RepeatableRead = 'repeatable read';

    public static function neededBy(CommandCall $call): self
    {
        if ($call->needsSnapshot()) {
            return self::RepeatableRead;
        }

        return self::ReadCommitted;
    }
}

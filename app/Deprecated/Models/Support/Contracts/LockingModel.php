<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Contracts;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Enums\ReadLock;

/**
 * A model read through the journal builder: a read that locks its records starts with locked().
 *
 * @deprecated
 */
interface LockingModel
{
    /**
     * @return JournalBuilder<*>
     */
    public static function locked(): JournalBuilder;

    /**
     * Remembers the lock this record was read under: every read through its relationships takes the same lock.
     */
    public function rememberReadLock(ReadLock $lock): void;
}

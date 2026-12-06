<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Enums\ReadLock;

/**
 * A model read through the journal builder: a read that locks its records starts with locked().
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

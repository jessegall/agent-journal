<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Contracts;

use App\Support\Eloquent\JournalBuilder;

/**
 * A model read through the journal builder: a read that locks its records starts with locked().
 */
interface LockingModel
{
    /**
     * @return JournalBuilder<*>
     */
    public static function locked(): JournalBuilder;
}

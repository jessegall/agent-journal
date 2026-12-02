<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Support\Eloquent\Exceptions\ProfileRevisionImmutable;

/**
 * Keeps an appended profile revision immutable.
 */
trait PreventsRevisionUpdates
{
    protected static function bootPreventsRevisionUpdates(): void
    {
        static::updating(fn (self $revision) => throw ProfileRevisionImmutable::for($revision->id));
    }
}

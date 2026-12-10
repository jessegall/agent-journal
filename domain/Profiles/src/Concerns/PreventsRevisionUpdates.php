<?php

declare(strict_types=1);

namespace Domain\Profiles\Concerns;

use Domain\Profiles\Exceptions\ProfileRevisionImmutable;

/**
 * Keeps an appended profile revision immutable.
 *
 * @deprecated
 */
trait PreventsRevisionUpdates
{
    protected static function bootPreventsRevisionUpdates(): void
    {
        static::updating(fn (self $revision) => throw ProfileRevisionImmutable::for($revision->id));
    }
}

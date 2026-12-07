<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Profiles\ProfileKey;
use App\States\Contracts\Events\Event;

/** The saved start policy named by the event can no longer be used. */
interface SessionRevisionRevoked extends Event
{
    public ProfileKey $key { get; }

    public int $revision { get; }
}

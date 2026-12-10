<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Contracts\Events\Event;

/** The saved start policy named by the event can no longer be used. 
 * @deprecated
 */
interface SessionRevisionRevoked extends Event
{
    public StartProfileKey $key { get; }

    public int $revision { get; }
}

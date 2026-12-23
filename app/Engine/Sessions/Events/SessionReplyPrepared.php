<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * The journal prepared the reply of an allowed session start of a run; it carries only where the start came from, and
 * the text of the reply stays with the request that sent it.
 */
#[DisplayOnly]
final readonly class SessionReplyPrepared implements DriverRunEvent
{
    public string $actorId;

    public function __construct(public RunOrigin $origin, public string $hookId)
    {
        $this->actorId = $origin->actorId;
    }
}

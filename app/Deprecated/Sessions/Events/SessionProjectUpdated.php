<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionProjectEvent;
use App\Deprecated\Sessions\Data\SessionProjectVersion;

/**
 * @deprecated
 */
abstract readonly class SessionProjectUpdated implements SessionProjectEvent
{
    public string $sessionId;

    public string $projectId;

    /**
     * The fact about the session's project at the version it reached.
     */
    public function __construct(public SessionProjectVersion $version)
    {
        $this->sessionId = $version->sessionId;
        $this->projectId = $version->projectId;
    }
}

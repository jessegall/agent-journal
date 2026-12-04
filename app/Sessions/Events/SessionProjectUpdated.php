<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionProjectEvent;
use App\Sessions\Data\SessionProjectVersion;

abstract readonly class SessionProjectUpdated implements SessionProjectEvent
{
    use DefersUntilCommit;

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

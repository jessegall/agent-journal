<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\Data\SessionProjectVersion;
use App\Sessions\Events\SessionEvent;
use App\Sessions\SessionEntity;

interface SessionProjectEvent extends SessionEntity, SessionEvent
{
    public string $sessionId { get; }

    public string $projectId { get; }

    public SessionProjectVersion $version { get; }
}

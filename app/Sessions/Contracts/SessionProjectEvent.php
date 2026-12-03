<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Sessions\Events\SessionEvent;

interface SessionProjectEvent extends SessionEvent
{
    public string $sessionId { get; }

    public string $projectId { get; }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Deprecated\Sessions\Data\SessionProjectVersion;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * @deprecated
 */
interface SessionProjectEvent extends SessionEvent
{
    public string $sessionId { get; }

    public string $projectId { get; }

    public SessionProjectVersion $version { get; }
}

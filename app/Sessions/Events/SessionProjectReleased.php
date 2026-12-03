<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionProjectEvent;

/**
 * A session released the project after its container exited.
 */
final readonly class SessionProjectReleased implements SessionProjectEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId, public string $projectId) {}
}

<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionProjectEvent;

/**
 * A session changed how it works in a project.
 */
final readonly class SessionProjectChanged implements SessionProjectEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId, public string $projectId) {}
}

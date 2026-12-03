<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionProjectEvent;

/**
 * A session took its project into its container.
 */
final readonly class SessionProjectAdmitted implements SessionProjectEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sessionId, public string $projectId) {}
}

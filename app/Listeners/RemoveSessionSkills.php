<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentSessionEnded;
use App\Skills\SessionSkillService;

/**
 * Removes an ended session's skills folder: no run of it starts any more, and its container was stopped first.
 */
final readonly class RemoveSessionSkills implements Listener
{
    public function __construct(private SessionSkillService $skills) {}

    public function handle(AgentSessionEnded $event): void
    {
        $this->skills->remove($event->sessionId);
    }
}

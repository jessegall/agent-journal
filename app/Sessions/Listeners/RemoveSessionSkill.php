<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Sessions\Events\AgentSessionEnded;
use App\Skills\SessionSkillService;

/**
 * Removes an ended session's skills folder: no run of it starts any more, and its container was stopped first.
 *
 * @deprecated
 */
final readonly class RemoveSessionSkill implements Listener
{
    public function __construct(private SessionSkillService $skills) {}

    public function handle(AgentSessionEnded $event): void
    {
        $this->skills->remove($event->sessionId);
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Sessions\Events\AgentSessionEnded;
use App\Deprecated\Skills\SessionSkillService;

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

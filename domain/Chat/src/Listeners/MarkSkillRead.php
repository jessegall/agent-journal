<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Skills\Events\SkillRead;
use Domain\Chat\Commands\RecordActivityMark\RecordActivityMarkCommand;
use Domain\Chat\Enums\ActivityMarkKind;

/**
 * An agent read a skill its session was handed: its chat shows a small mark naming the skill.
 */
final readonly class MarkSkillRead implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(SkillRead $event): void
    {
        $session = AgentSession::findById($event->sessionId);
        $agent = ActorReference::forAgent($session->agent_id);

        $this->commands->run(new RecordActivityMarkCommand($agent, ActivityMarkKind::SkillRead, $event->skillKey));
    }
}

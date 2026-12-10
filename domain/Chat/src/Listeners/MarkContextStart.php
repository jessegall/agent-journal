<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Agents\Events\ContextStarted;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\MarkContextStart\MarkContextStartCommand;

/**
 * An agent's context started: its chats mark the session start, resume, clear or compaction.
 *
 * @deprecated
 */
final readonly class MarkContextStart implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(ContextStarted $event): void
    {
        $agent = ActorReference::forAgent($event->target->agentId);

        $this->commands->run(new MarkContextStartCommand($agent, $event->type));
    }
}

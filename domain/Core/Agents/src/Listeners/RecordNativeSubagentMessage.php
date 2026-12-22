<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Models\Agent;

/**
 * Keeps what an agent and a native child of it write each other while the child works.
 */
final readonly class RecordNativeSubagentMessage
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the message the call brought; nothing for a child the journal does not know.
     */
    public function handle(HookCalled $call): void
    {
        foreach ($call->subagentMessage as $sent) {
            $host = Agent::query()->forActorId($call->actorId)->option();

            foreach ($host->flatMap(
                static fn (Agent $agent) => Agent::query()->nativeChildOf($agent, $sent->key)->option(),
            ) as $child) {
                $words = SubagentWords::message($sent->words, $sent->isByChild);

                $this->commands->dispatch(new RecordSubagentMessageCommand($child->id, $words, $call->subject));
            }
        }
    }
}

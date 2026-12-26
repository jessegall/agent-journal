<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Models\Agent;

/**
 * Keeps what an agent and a native child of it write each other while the child works.
 */
final readonly class RecordNativeAgentMessage
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the message the call brought; nothing for a child the journal does not know.
     */
    public function handle(HookCalled $call): void
    {
        foreach ($call->nativeMessage as $sent) {
            foreach (Agent::query()->withNativeKey($sent->key)->option() as $child) {
                $words = WorkWords::message($sent->words, $sent->isByChild);

                $this->commands->dispatch(new RecordWorkMessageCommand($child->id, $words, $call->subject));
            }
        }
    }
}

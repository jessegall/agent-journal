<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentCopyLagChanged;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\CopyLagPrompt;

/**
 * Tells the parent of an agent once when files changed both in the agent's copy and on the branch it was made from.
 */
final readonly class TellParentOfSharedChanges
{
    public function __construct(private CommandBus $commands, private CopyLagPrompt $prompt) {}

    /**
     * Holds the notice for the parent.
     */
    public function handle(AgentCopyLagChanged $event): void
    {
        if (! $event->hasNewSharedFiles || ! $event->lag->isBehind()) {
            return;
        }

        if (! $this->prompt->isWantedBy($event->actorId)) {
            return;
        }

        $agent = Agent::query()->findOrFail($event->agentId);

        foreach (Agent::query()->parentOf($event->actorId)->option() as $parent) {
            $text = trans_choice('agents.prompts.subagent_copy_behind', $event->lag->commits, [
                'name' => $agent->name,
                'base' => $event->lag->base,
                'files' => implode(', ', $event->lag->files),
            ]);

            $source = "copy-lag:{$event->agentId}:{$event->lag->commit}";

            $this->commands->dispatch(
                new HoldAgentNoticeCommand($parent->actor_id, HoldAgentNoticeData::new($source, $text)),
            );
        }
    }
}

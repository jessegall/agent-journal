<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\SubagentStepShown;
use Domain\Chat\Support\CurrentToolWords;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the words for each step of a subagent to whom it works for: the tool it starts to use, and that it thinks again once
 * the tool is done.
 */
#[DisplayOnly]
final readonly class ShowSubagentStep implements NewestDisplay
{
    public function __construct(private AgentsApi $agents, private Dispatcher $events) {}

    /**
     * Shows the step of a tool call the subagent made itself; any other call changes how it stands, which pages read.
     */
    public function handle(HookCalled $call): void
    {
        if (self::shownBy($call)->isEmpty()) {
            return;
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($call->actorId)->subagents()) as $agent) {
            foreach ($agent->ownerActorId as $ownerId) {
                $this->events->dispatch(
                    new SubagentStepShown($ownerId, $agent->id, $call->hookId, self::lineOf($call)),
                );
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof HookCalled || $event->isSubagentTool) {
            return new None();
        }

        if (! $event->isToolRequest() && ! $event->isToolFinish()) {
            return new None();
        }

        return new Some($event->actorId);
    }

    /**
     * The words for the step: what the tool does, or that the agent thinks again.
     */
    private static function lineOf(HookCalled $call): string
    {
        return $call->toolType
            ->filter(static fn (): bool => $call->isToolRequest())
            ->map(CurrentToolWords::of(...))
            ->getOrElse(__('chat.agent_bar.thinking_label'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Options\Option;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\SubagentStepShown;
use Domain\Chat\Support\CurrentToolWords;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Filters\AgentFilters;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the words for each step of a subagent to whom it works for: the tool it starts to use, and that it thinks again once
 * the tool is done.
 */
#[DisplayOnly]
final readonly class ShowSubagentStep
{
    public function __construct(private AgentsApi $agents, private Dispatcher $events) {}

    /**
     * Tells the step of a tool call the subagent made itself; any other call changes how it stands, which pages read.
     */
    public function handle(HookCalled $call): void
    {
        $isStep = ($call->isToolRequest() || $call->isToolFinish()) && ! $call->isSubagentTool;

        if (! $isStep) {
            return;
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($call->actorId)->limit(1)) as $agent) {
            foreach ($agent->parentId->flatMap(static fn (): Option => $agent->ownerActorId) as $ownerId) {
                $this->events->dispatch(new SubagentStepShown($ownerId, $agent->id, $call->hookId, self::lineOf($call)));
            }
        }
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

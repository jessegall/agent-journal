<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\AgentStartStepData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\AgentStart;

/**
 * Reads the current start of an agent in an inbox.
 */
final readonly class AgentStartsReader
{
    /**
     * What the start of the agent for the inbox does now, for one that runs and does not read its message yet.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function lineOf(string $actorId, string $inboxId): Option
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->filterNot(self::readsPrompt(...))
            ->map(self::lineFor(...));
    }

    /**
     * Whether the agent could not start for the inbox and was not tried again since.
     */
    public function hasFailed(string $actorId, string $inboxId): bool
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Failed)
            ->exists();
    }

    /**
     * Whether the agent is reading its prompt.
     */
    private static function readsPrompt(AgentStart $start): bool
    {
        return in_array(StartStep::ReadPrompt, $start->stepsThatAre(StartStepStatus::Running), true);
    }

    /**
     * What the agent is doing now.
     */
    private static function lineFor(AgentStart $start): string
    {
        $steps = $start->steps->values()->all();

        return AgentStartStepData::lineOf($start->status, $steps);
    }
}

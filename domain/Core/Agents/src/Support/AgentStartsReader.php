<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentStartResource;

/**
 * Reads the current start of an agent in an inbox.
 */
final readonly class AgentStartsReader
{
    /**
     * The start of the agent for the inbox that runs now and does not read its message yet.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<AgentStartResource>
     */
    public function runningStartOf(string $actorId, string $inboxId): Option
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->map(static fn (AgentStart $start): AgentStartResource => $start->asResource())
            ->filterNot(static fn (AgentStartResource $start): bool => $start->isReadingPrompt());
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
     * What the start does now; none while it is at the program itself, which is what starting means.
     *
     * @param  AgentStartResource  $start
     * @return Option<string>
     */
    public static function lineOf(AgentStartResource $start): Option
    {
        if (StartProgressData::stepOf($start->status, $start->steps)->is(StartStep::StartDriver)) {
            return new None();
        }

        return new Some(StartProgressData::lineOf($start->status, $start->steps));
    }
}

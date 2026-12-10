<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordActivity;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Events\ActivityRecorded;
use App\Agents\Models\ActivityEntry;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use Generator;

/**
 * Writes the entry under the agent's project, or under no project for an actor that works in no session, and
 * notifies open pages once it is saved.
 *
 * @deprecated
 */
final readonly class RecordActivityHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(RecordActivityCommand $command): Generator
    {
        $agent = $command->agent;

        $owner = $this->ownerOf($agent);
        $entry = ActivityEntry::create($agent, $command->type, $command->subject, $owner);
        $recorded = new ActivityRecorded($entry->id);

        yield $this->afterCommit($recorded);
    }

    /**
     * The acting agent's project; an entry of any other actor names none.
     */
    private function ownerOf(ActorReference $actor): ProjectOwner
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return ProjectOwner::global();
        }

        return AgentResolver::one($actor->id)->resolve()->projectOwner();
    }
}

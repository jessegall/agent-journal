<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Inboxes;

use App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A member hands its place in an inbox over to another actor, who joins as it leaves.
 */
#[TestsCommand(HandOverInboxCommand::class)]
final class HandOverInboxTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    public function test_the_new_actor_joins_as_the_old_one_leaves(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Builder');
        $planner = $this->journal->actorCalled('Planner');
        $builder = $this->journal->actorCalled('Builder');
        $inboxId = $this->journal->run(new OpenInboxCommand([$this->journal->actorCalled('Owner'), $planner], 'Room'))->get()->id;

        $this->journal->run(new HandOverInboxCommand($inboxId, $planner, $builder));

        $this->assertSame(
            [false, true],
            [InboxResolver::one($inboxId)->resolve()->hasActiveMember($planner), InboxResolver::one($inboxId)->resolve()->hasActiveMember($builder)],
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Inboxes;

use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * An actor joins an inbox and is attached to it; the inbox's address follows its new member set unless another inbox
 * already holds that set, and an actor's own inbox stays bound to its actor.
 */
#[TestsCommand(JoinInboxCommand::class)]
final class JoinInboxTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Reviewer');
    }

    public function test_the_joined_actor_is_attached(): void
    {
        $inboxId = $this->open(['Owner']);

        $this->journal->run(new JoinInboxCommand($inboxId, $this->journal->actorCalled('Planner')));

        $this->assertTrue(InboxResolver::one($inboxId)->resolve()->hasActiveMember($this->journal->actorCalled('Planner')));
    }

    public function test_a_join_moves_the_address_to_the_new_member_set(): void
    {
        $inboxId = $this->open(['Owner', 'Planner']);

        $this->journal->run(new JoinInboxCommand($inboxId, $this->journal->actorCalled('Reviewer')));

        $this->assertSame($inboxId, $this->open(['Reviewer', 'Planner', 'Owner']));
        $this->assertNotSame($inboxId, $this->open(['Owner', 'Planner']));
    }

    public function test_an_inbox_that_already_holds_the_new_set_keeps_its_address(): void
    {
        $holder = $this->open(['Owner', 'Planner', 'Reviewer']);
        $joined = $this->open(['Owner', 'Planner']);

        $this->journal->run(new JoinInboxCommand($joined, $this->journal->actorCalled('Reviewer')));

        $this->assertSame($holder, $this->open(['Owner', 'Planner', 'Reviewer']));
        $this->assertTrue(InboxResolver::one($joined)->resolve()->hasActiveMember($this->journal->actorCalled('Reviewer')));
    }

    public function test_an_actors_inbox_stays_bound_to_it_after_a_join(): void
    {
        $owner = $this->journal->actorCalled('Owner');
        $ownerInbox = $this->journal->inboxes()->defaultOf($owner)->id;

        $this->journal->run(new JoinInboxCommand($ownerInbox, $this->journal->actorCalled('Planner')));

        $this->assertSame($ownerInbox, $this->journal->inboxes()->defaultOf($owner)->id);
    }

    /**
     * @param  list<string>  $names
     */
    private function open(array $names): string
    {
        return $this->journal->run(new OpenInboxCommand(array_map($this->journal->actorCalled(...), $names), 'Room'))->get()->id;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Access\Exceptions\ActorNotAllowed;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Resolvers\Inboxes\InboxResolver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A member leaves an inbox and loses its access; an actor that is not a member leaves nothing behind. The inbox's
 * address moves to the members left, or is dropped when another inbox already holds that set.
 */
#[TestsCommand(RemoveInboxMembersCommand::class)]
final class RemoveInboxMembersTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Reviewer')->agent('Stranger');
    }

    public function test_the_members_named_leave_in_one_write_and_a_stranger_changes_nothing(): void
    {
        $planner = $this->journal->actorCalled('Planner');
        $inboxId = $this->open(['Owner', 'Planner']);

        $this->journal->run(new RemoveInboxMembersCommand($inboxId, [$planner, $this->journal->actorCalled('Stranger')]));

        $this->assertFalse(InboxResolver::one($inboxId)->resolve()->hasActiveMember($planner));
        $this->assertTrue(InboxResolver::one($inboxId)->resolve()->hasActiveMember($this->journal->actorCalled('Owner')));
    }

    public function test_a_member_removes_itself_and_the_others_stay(): void
    {
        $planner = $this->journal->actorCalled('Planner');
        $inboxId = $this->open(['Owner', 'Planner']);

        $this->journal->runAs('Planner', new RemoveInboxMembersCommand($inboxId, [$planner]));

        $inbox = InboxResolver::one($inboxId)->resolve();
        $this->assertFalse($inbox->hasActiveMember($planner));
        $this->assertTrue($inbox->hasActiveMember($this->journal->actorCalled('Owner')));
    }

    public function test_an_actor_that_is_no_member_is_refused(): void
    {
        $stranger = $this->journal->actorCalled('Stranger');
        $inboxId = $this->open(['Owner', 'Planner']);

        $this->assertThrows(
            fn () => $this->journal->runAs('Stranger', new RemoveInboxMembersCommand($inboxId, [$stranger])),
            ActorNotAllowed::class,
        );
    }

    public function test_a_leave_moves_the_address_to_the_members_left(): void
    {
        $inboxId = $this->open(['Owner', 'Planner', 'Reviewer']);

        $this->leave($inboxId, 'Reviewer');

        $this->assertSame($inboxId, $this->open(['Planner', 'Owner']));
        $this->assertNotSame($inboxId, $this->open(['Owner', 'Planner', 'Reviewer']));
    }

    public function test_a_leave_drops_the_address_when_another_inbox_holds_the_members_left(): void
    {
        $holder = $this->open(['Owner', 'Planner']);
        $left = $this->open(['Owner', 'Planner', 'Reviewer']);

        $this->leave($left, 'Reviewer');

        $this->assertSame($holder, $this->open(['Owner', 'Planner']));
        $this->assertNotSame($left, $this->open(['Owner', 'Planner', 'Reviewer']));
    }

    public function test_a_departed_actor_loses_access_and_a_read_never_restores_it(): void
    {
        $reviewer = $this->journal->actorCalled('Reviewer');
        $inboxId = $this->open(['Owner', 'Planner', 'Reviewer']);

        $this->leave($inboxId, 'Reviewer');
        $this->open(['Owner', 'Planner']);

        $this->assertFalse(InboxResolver::one($inboxId)->resolve()->hasActiveMember($reviewer));
    }

    private function leave(string $inboxId, string $name): void
    {
        $this->journal->run(new RemoveInboxMembersCommand($inboxId, [$this->journal->actorCalled($name)]));
    }

    /**
     * @param  list<string>  $names
     */
    private function open(array $names): string
    {
        return $this->journal->run(new OpenInboxCommand(array_map($this->journal->actorCalled(...), $names), 'Room'))->get()->id;
    }
}

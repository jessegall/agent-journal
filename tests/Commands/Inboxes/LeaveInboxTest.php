<?php

declare(strict_types=1);

namespace Tests\Commands\Inboxes;

use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A member leaves an inbox it is in, an invited member as well as the owner; an actor that is no member is refused.
 */
#[TestsCommand(LeaveInboxCommand::class)]
final class LeaveInboxTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    private string $inboxId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->user('Kim')->admitInboxMember('Kim');
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Sam')];
        $this->inboxId = $this->journal->run(new OpenInboxCommand($members, 'Design'))->get()->id;
    }

    public function test_an_invited_member_leaves_and_the_others_stay(): void
    {
        $this->journal->runAs('Sam', new LeaveInboxCommand($this->inboxId));

        $inbox = InboxResolver::one($this->inboxId)->resolve();
        $this->assertFalse($inbox->hasActiveMember($this->journal->actorCalled('Sam')));
        $this->assertTrue($inbox->hasActiveMember($this->journal->actorCalled('Owner')));
    }

    public function test_an_actor_that_is_no_member_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->journal->runAs('Kim', new LeaveInboxCommand($this->inboxId)),
            InboxUnavailable::class,
        );
    }
}

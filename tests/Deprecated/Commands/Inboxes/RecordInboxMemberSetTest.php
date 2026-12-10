<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Inboxes;

use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Inboxes\Commands\RecordInboxMemberSet\RecordInboxMemberSetCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * An inbox is found by the set of its members: recording the set again keeps it found by its members, and an inbox
 * left empty is found by none.
 */
#[TestsCommand(RecordInboxMemberSetCommand::class)]
final class RecordInboxMemberSetTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
    }

    public function test_an_inbox_stays_found_by_its_members_when_its_set_is_recorded_again(): void
    {
        $inboxId = $this->open(['Owner', 'Planner']);

        $this->journal->run(new RecordInboxMemberSetCommand($inboxId));

        $this->assertSame($inboxId, $this->open(['Planner', 'Owner']));
    }

    public function test_an_inbox_left_empty_is_found_by_no_member_set(): void
    {
        $inboxId = $this->open(['Owner', 'Planner']);
        $members = array_map($this->journal->actorCalled(...), ['Owner', 'Planner']);
        $this->journal->run(new RemoveInboxMembersCommand($inboxId, $members));

        $this->journal->run(new RecordInboxMemberSetCommand($inboxId));

        $this->assertNotSame($inboxId, $this->open(['Owner', 'Planner']));
    }

    /**
     * @param  list<string>  $names
     */
    private function open(array $names): string
    {
        return $this->journal->run(new OpenInboxCommand(array_map($this->journal->actorCalled(...), $names), 'Room'))->get()->id;
    }
}

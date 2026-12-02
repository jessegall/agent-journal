<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AuthorizeSubagentAssignment\AuthorizeSubagentAssignmentCommand;
use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Models\Agents\SubagentAssignment;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner lets a root agent delegate under one of the owner's own messages in its conversation: authorizing it
 * again answers the same assignment, another message while one is open is refused, and so is a message not the
 * owner's or outside the agent's conversation.
 */
#[TestsCommand(AuthorizeSubagentAssignmentCommand::class)]
final class AuthorizeSubagentAssignmentTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Main')->agent('Other')->sharedInbox('Owner', 'Main')->sharedInbox('Owner', 'Other');
    }

    public function test_the_owners_message_opens_one_assignment_and_asking_again_answers_it(): void
    {
        $message = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Main'), 'Delegate.');
        $agentId = $this->journal->agentCalled('Main')->id;

        $first = $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $message->id));
        $again = $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $message->id));

        $this->assertSame([$first, 1], [$again, SubagentAssignment::query()->count()]);
    }

    public function test_another_message_while_one_assignment_is_open_is_refused(): void
    {
        $inbox = $this->journal->sharedInboxOf('Owner', 'Main');
        $agentId = $this->journal->agentCalled('Main')->id;
        $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand(
            $agentId,
            $this->journal->postMessage('Owner', $inbox, 'Delegate.')->id,
        ));

        $this->expectException(SubagentAssignmentRefused::class);
        $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand(
            $agentId,
            $this->journal->postMessage('Owner', $inbox, 'Delegate more.')->id,
        ));
    }

    public function test_a_message_outside_the_agents_conversation_or_not_the_owners_is_refused(): void
    {
        $agentId = $this->journal->agentCalled('Main')->id;
        $elsewhere = $this->journal->postMessage('Owner', $this->journal->sharedInboxOf('Owner', 'Other'), 'Delegate.');
        $byTheAgent = $this->journal->postMessage('Main', $this->journal->sharedInboxOf('Owner', 'Main'), 'Let me.');

        $this->assertThrows(
            fn () => $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $elsewhere->id)),
            SubagentAssignmentRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->asOwner(new AuthorizeSubagentAssignmentCommand($agentId, $byTheAgent->id)),
            SubagentAssignmentRefused::class,
        );
        $this->assertSame(0, SubagentAssignment::query()->count());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Support\PrivateTurns;
use Domain\Core\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrivateTurns::class)]
final class PrivateTurnsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $ada;

    private Actor $bob;

    private Actor $writer;

    private Actor $reader;

    private string $ownInboxId;

    private string $sharedInboxId;

    public function test_a_turn_in_a_chat_of_ones_own_is_private_and_one_in_a_shared_chat_is_not(): void
    {
        $this->seedChats();

        $this->assertTrue($this->isPrivateIn($this->writer, $this->ownInboxId));
        $this->assertFalse($this->isPrivateIn($this->writer, $this->sharedInboxId));
    }

    public function test_a_message_carries_the_chats_its_writer_worked_for_to_whoever_reads_it(): void
    {
        $this->seedChats();

        $this->assertTrue($this->isPrivateAfterReading($this->ownInboxId));
        $this->assertFalse($this->isPrivateAfterReading($this->sharedInboxId));
    }

    public function test_a_chat_made_while_working_in_a_shared_chat_is_not_private(): void
    {
        $this->seedChats();

        $this->assertTrue($this->isPrivateIn($this->reader, $this->chatMadeFrom($this->ownInboxId)));
        $this->assertFalse($this->isPrivateIn($this->reader, $this->chatMadeFrom($this->sharedInboxId)));
    }

    public function test_a_shared_chat_stays_shared_after_the_other_user_left_it(): void
    {
        $this->seedChats();

        $leave = new LeaveInboxCommand($this->sharedInboxId);
        $this->asActor($this->bob, fn (): mixed => $this->dispatch($leave));

        $this->assertFalse($this->isPrivateIn($this->writer, $this->sharedInboxId));
    }

    public function test_an_agent_that_takes_the_other_user_out_does_not_make_the_chat_private(): void
    {
        $this->seedChats();

        $remove = new RemoveInboxMemberCommand($this->sharedInboxId, $this->bob->actorId());
        $this->asActor($this->writer, fn (): mixed => $this->dispatch($remove));

        $this->assertFalse($this->isPrivateIn($this->writer, $this->sharedInboxId));
    }

    private function seedChats(): void
    {
        $this->ada = $this->actor();
        $this->bob = $this->newActor();
        $this->writer = $this->agentActor();
        $this->reader = $this->agentActor();
        $this->ownInboxId = $this->openInbox('Own', $this->ada, $this->writer)->id;
        $this->sharedInboxId = $this->openInbox('Shared', $this->ada, $this->bob, $this->writer)->id;
    }

    private function isPrivateIn(Actor $agent, string $inboxId): bool
    {
        $runId = $this->workInRun($agent, $inboxId)->id;

        return $this->app->make(PrivateTurns::class)->isPrivateTo($this->ada->actorId(), $agent->actorId(), $runId);
    }

    /**
     * Whether the reader's turn stays private once it read what the writer wrote from a turn in that chat.
     */
    private function isPrivateAfterReading(string $writtenFromInboxId): bool
    {
        $between = $this->openInbox('Between', $this->writer, $this->reader)->id;

        $this->workInRun($this->writer, $writtenFromInboxId);

        $messageId = $this->asActor($this->writer, fn (): string => $this->app->make(InboxesApi::class)
            ->send($between, 'List the machines.')->id);
        $runId = $this->workInRun($this->reader, $between)->id;
        $read = new ReadMessageCommand($between, $messageId);

        $this->asActor($this->reader, fn (): mixed => $this->dispatch($read));

        return $this->app->make(PrivateTurns::class)
            ->isPrivateTo($this->ada->actorId(), $this->reader->actorId(), $runId);
    }

    private function chatMadeFrom(string $inboxId): string
    {
        $this->workInRun($this->writer, $inboxId);

        return $this->asActor($this->writer, fn (): string => $this->openInbox('Made', $this->writer, $this->reader)->id);
    }
}

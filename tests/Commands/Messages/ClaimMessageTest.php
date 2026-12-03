<?php

declare(strict_types=1);

namespace Tests\Commands\Messages;

use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Messages\Commands\ClaimMessage\ClaimMessageCommand;
use App\Messages\Commands\HandleMessageRead\HandleMessageReadCommand;
use App\Messages\Enums\ReaderAction;
use App\Messages\Events\MessageClaimed;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Messages\Models\MessageReadEntry;
use Illuminate\Support\Facades\Event;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\MessageWorkScene;
use Tests\TestCase;

/**
 * Exactly one reader's claim on a message survives, while every member still reads it; a claim after an independent
 * grant loses without taking that grant away; a member without a read, or no longer attached, holds no claim; a
 * replay answers the saved claim and raises no second fact.
 */
#[TestsCommand(ClaimMessageCommand::class)]
final class ClaimMessageTest extends TestCase
{
    use CommitsHookRows;
    use MessageWorkScene;

    private const array TABLES = ['messages', 'message_reads', 'message_handlings'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->postToTeam();
    }

    public function test_exactly_one_claimant_wins_and_both_keep_their_read(): void
    {
        $this->readersDo(ReaderAction::Claim);
        $this->read('Planner');
        $this->read('Reviewer');

        $planner = $this->claim('Planner');
        $reviewer = $this->claim('Reviewer');

        $this->assertSame([true, false], [$planner, $reviewer]);
        $this->assertSame(1, MessageHandling::query()->count());
        $this->assertSame(2, MessageReadEntry::query()->count());
    }

    public function test_a_claim_after_an_independent_grant_loses_and_the_grant_stays(): void
    {
        $this->readersDo(ReaderAction::Claim, ['Planner' => ReaderAction::Participate]);
        $this->read('Planner');
        $this->read('Reviewer');
        $this->journal->actAs('Planner')->run(new HandleMessageReadCommand($this->message->id));

        $this->assertFalse($this->claim('Reviewer'));
        $this->assertSame(
            [[$this->journal->agentCalled('Planner')->id, false]],
            MessageHandling::query()->get()->map(fn (MessageHandling $grant) => [$grant->reader_id, $grant->exclusive])->all(),
        );
    }

    public function test_a_member_without_a_read_or_no_longer_attached_holds_no_claim(): void
    {
        $this->readersDo(ReaderAction::Observe);
        $this->read('Reviewer');
        $this->journal->run(new LeaveInboxCommand($this->message->inbox_id, [$this->journal->actorCalled('Reviewer')]));

        $this->assertSame([false, false], [$this->claim('Planner'), $this->claim('Reviewer')]);
        $this->assertSame(0, MessageHandling::query()->count());
    }

    public function test_a_replay_replies_the_saved_claim_and_raises_no_second_fact(): void
    {
        $this->readersDo(ReaderAction::Claim);
        Event::fake([MessageClaimed::class]);
        $this->read('Planner');

        $first = $this->claim('Planner');
        $again = $this->claim('Planner');

        $this->assertSame([true, true], [$first, $again]);
        Event::assertDispatchedTimes(MessageClaimed::class, 1);
        $this->assertSame(1, Message::query()->findOrFail($this->message->id)->handling_revision);
    }

    private function claim(string $name): bool
    {
        return $this->journal->actAs($name)->run(new ClaimMessageCommand($this->message->id));
    }
}

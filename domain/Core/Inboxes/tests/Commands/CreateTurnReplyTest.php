<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateTurnReply\CreateTurnReplyCommand;
use Domain\Core\Inboxes\Commands\PresentMessages\PresentMessagesCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[CommandTest(CreateTurnReplyCommand::class)]
final class CreateTurnReplyTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The run the agent was shown the messages in.
     */
    private const string RUN = '01J0000000000000000000RUN0';

    /**
     * The turn the agent was shown the messages in.
     */
    private const string TURN = '01J000000000000000000TURN0';

    public function test_a_turn_s_reply_answers_the_questions_it_was_shown_and_replies_to_the_newest(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(2);

        $this->recordEvents();

        $reply = $this->finish($inbox, $agent, answersOnly: false);

        $this->assertSame($questionIds[1], $reply->get()->repliesToMessageId->get());
        $this->assertDatabaseMissing('message_receipts', ['actor_id' => $agent->getKey(), 'answer_id' => null]);
        $this->assertDatabaseCount('message_receipts', 2);
        $this->assertRaised(TurnReplyWritten::class, fn (TurnReplyWritten $event) => $event->coveredIds === $questionIds);
    }

    public function test_a_turn_writes_its_reply_once(): void
    {
        [$inbox, $agent] = $this->agentShownQuestions(1);

        $first = $this->finish($inbox, $agent, answersOnly: false);
        $again = $this->finish($inbox, $agent, answersOnly: false);

        $this->assertSame($first->get()->id, $again->get()->id);
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_a_reply_that_must_answer_writes_nothing_when_the_turn_was_shown_no_question(): void
    {
        $agent = $this->actor();
        $inbox = $this->inboxWith($agent);

        $reply = $this->finish($inbox, $agent, answersOnly: true);

        $this->assertTrue($reply->isEmpty());
        $this->assertDatabaseCount('messages', 0);
    }

    /**
     * An inbox where the agent was shown questions of another member in the test turn, with their ids, oldest first.
     *
     * @param  int  $count
     * @return array{InboxResource, Actor, list<string>}
     */
    private function agentShownQuestions(int $count): array
    {
        $asker = $this->actor();
        $agent = $this->newActor();
        $inbox = $this->inboxWith($asker, $agent);
        $questionIds = [];

        foreach (range(1, $count) as $number) {
            $questionIds[] = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => "Q{$number}"]), None::create()))->id;
        }

        $this->asActor($agent, fn () => $this->dispatch(new PresentMessagesCommand($inbox->id, $questionIds, $this->originOf($inbox, $agent), self::TURN)));

        return [
            $inbox,
            $agent,
            $questionIds,
        ];
    }

    /**
     * Writes the agent's reply that ends the test turn.
     *
     * @param  InboxResource  $inbox
     * @param  Actor  $agent
     * @param  bool  $answersOnly
     * @return Option<MessageResource>
     */
    private function finish(InboxResource $inbox, Actor $agent, bool $answersOnly): Option
    {
        $command = new CreateTurnReplyCommand(
            $inbox->id,
            $this->originOf($inbox, $agent),
            CreateMessageData::from(['body' => 'Done']),
            None::create(),
            new Some(self::TURN),
            None::create(),
            $answersOnly,
        );

        return $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The agent's run in the inbox.
     */
    private function originOf(InboxResource $inbox, Actor $agent): RunOrigin
    {
        return new RunOrigin(self::RUN, $agent->getKey(), 'inbox:'.$inbox->id);
    }
}

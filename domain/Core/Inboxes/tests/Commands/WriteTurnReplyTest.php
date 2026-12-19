<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\PresentMessages\PresentMessagesCommand;
use Domain\Core\Inboxes\Commands\WriteTurnReply\WriteTurnReplyCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[CommandTest(WriteTurnReplyCommand::class)]
final class WriteTurnReplyTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The agent's run in each inbox, by the inbox's id.
     *
     * @var array<string, DriverRun>
     */
    private array $runs = [];

    /**
     * The turn the agent was shown the messages in.
     */
    private const string TURN = '01J000000000000000000TURN0';

    /**
     * A turn after it, in which the agent was shown nothing.
     */
    private const string LATER_TURN = '01J000000000000000000TURN1';

    /**
     * An answer given with the reply command.
     */
    private const string REPLY = "Yes.\n\n  Kept as written. ";

    public function test_a_turn_s_reply_answers_the_questions_it_was_shown_and_replies_to_the_newest(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(2);

        $this->recordEvents();

        $reply = $this->finish($inbox, $agent, requiresQuestion: false);

        $this->assertSame($questionIds[1], $reply->get()->repliesToMessageId->get());

        $this->assertDatabaseMissing('message_receipts', [
            'actor_id' => $agent->getKey(),
            'reply_id' => null,
        ]);

        $this->assertDatabaseCount('message_receipts', 2);
        $this->assertRaised(TurnReplyWritten::class, fn (TurnReplyWritten $event) => $event->coveredIds === $questionIds);
    }

    public function test_a_turn_writes_its_reply_once(): void
    {
        [$inbox, $agent] = $this->agentShownQuestions(1);

        $first = $this->finish($inbox, $agent, requiresQuestion: false);
        $again = $this->finish($inbox, $agent, requiresQuestion: false);

        $this->assertSame($first->get()->id, $again->get()->id);
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_a_reply_that_needs_a_question_writes_nothing_when_the_turn_was_shown_no_question(): void
    {
        $agent = $this->actor();
        $inbox = $this->inboxWith($agent);

        $reply = $this->finish($inbox, $agent, requiresQuestion: true);

        $this->assertTrue($reply->isEmpty());
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_final_words_with_the_reply_command_reply_to_the_message_they_name(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $words = $this->commandFor($inbox->id, $first->number).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words)->get();

        $this->assertSame($questionIds[0], $reply->repliesToMessageId->get());
        $this->assertSame(self::REPLY, $reply->body);
    }

    public function test_the_reply_command_answers_a_message_of_another_chat_and_the_turn_s_chat_gets_no_copy(): void
    {
        [$inbox, $agent] = $this->agentShownQuestions(1);
        [$other, , $secondIds] = $this->agentShownQuestions(1, $agent);

        $target = $this->messageOf($other->id, $secondIds[0]);
        $words = $this->commandFor($other->id, $target->number).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words)->get();

        $this->assertSame($other->id, $reply->inboxId);

        $this->assertDatabaseMissing('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agent->getKey(),
        ]);
    }

    public function test_the_reply_command_is_dropped_when_the_agent_already_replied_to_that_message(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(1);

        $target = $this->messageOf($inbox->id, $questionIds[0]);
        $data = CreateMessageData::from(['body' => 'Done']);

        $firstReply = $this->asActor($agent, fn () => $this->dispatch(new CreateMessageCommand($inbox->id, $data, new Some($target->id))));

        $this->recordEvents();

        $words = $this->commandFor($inbox->id, $target->number).self::REPLY;
        $reply = $this->finishWith($inbox, $agent, $words)->get();

        $this->assertSame($firstReply->id, $reply->id);
        $this->assertDatabaseCount('messages', 2);
        $this->assertRaised(TaggedReplyDropped::class, fn (TaggedReplyDropped $event) => $event->writerId === $agent->getKey());
    }

    public function test_a_command_for_a_message_answered_in_an_earlier_turn_gives_the_turn_s_own_reply(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(1);

        $target = $this->messageOf($inbox->id, $questionIds[0]);

        $this->finishWith($inbox, $agent, 'Still waiting.');

        $words = $this->commandFor($inbox->id, $target->number).self::REPLY;
        $reply = $this->finishWith($inbox, $agent, $words, turnId: self::LATER_TURN)->get();
        $again = $this->finishWith($inbox, $agent, $words, turnId: self::LATER_TURN)->get();

        $this->assertSame(self::REPLY, $reply->body);
        $this->assertSame($reply->id, $again->id);
        $this->assertDatabaseCount('messages', 3);
    }

    public function test_a_turn_that_is_not_known_and_was_given_no_message_still_writes_its_answer(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(1);

        $target = $this->messageOf($inbox->id, $questionIds[0]);

        $this->finishWith($inbox, $agent, 'Still waiting.');

        $data = CreateMessageData::from(['body' => $this->commandFor($inbox->id, $target->number).self::REPLY]);
        $command = new WriteTurnReplyCommand($inbox->id, $this->runOf($inbox, $agent)->id, $data, false);
        $reply = $this->asActor($agent, fn () => $this->dispatch($command))->get();

        $this->assertSame(self::REPLY, $reply->body);
        $this->assertDatabaseCount('messages', 3);
    }

    public function test_the_files_of_the_final_words_come_with_the_turn_s_reply(): void
    {
        Storage::fake('uploads');

        [$inbox, $agent] = $this->agentShownQuestions(1);

        $file = UploadedFile::fake()->create('chart.png', 1);
        $reply = $this->finishWith($inbox, $agent, 'Here it is.', files: [$file])->get();

        $this->assertDatabaseHas('uploads', [
            'message_id' => $reply->id,
            'name' => 'chart.png',
        ]);
    }

    public function test_words_before_a_command_on_a_later_line_are_the_turn_s_reply_and_the_command_answers_its_message(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $lead = "Your second message came through.\n\n";
        $words = $lead.$this->commandFor($inbox->id, $first->number).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words)->get();

        $this->assertSame($lead, $reply->body);

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => self::REPLY,
            'replies_to_message_id' => $questionIds[0],
        ]);
    }

    public function test_the_command_without_its_bang_stays_the_turn_s_ordinary_reply(): void
    {
        [$inbox, $agent, $questionIds] = $this->agentShownQuestions(2);

        $first = $this->messageOf($inbox->id, $questionIds[0]);
        $words = substr($this->commandFor($inbox->id, $first->number), 1).self::REPLY;

        $reply = $this->finishWith($inbox, $agent, $words)->get();

        $this->assertSame($questionIds[1], $reply->repliesToMessageId->get());
        $this->assertSame($words, $reply->body);
    }

    public function test_the_reply_keeps_the_hook_call_that_closed_its_turn_and_takes_none_of_another_run(): void
    {
        [$inbox, $agent] = $this->agentShownQuestions(1);

        $run = $this->runOf($inbox, $agent);
        $secondRun = $this->workInRun($agent, $inbox->id);
        $stop = $this->recordedStop($run);
        $secondStop = $this->recordedStop($secondRun);

        $this->assertThrows(fn () => $this->closeWith($inbox, $agent, $run, $secondStop), ModelNotFoundException::class);

        $reply = $this->closeWith($inbox, $agent, $run, $stop)->get();

        $this->assertSame($stop, $this->messageOf($inbox->id, $reply->id)->closing_hook_id->get());
    }

    /**
     * An inbox where the agent was shown questions of another member in the test turn, with their ids, oldest first.
     *
     * @param  int  $count
     * @param  Actor|null  $agent  the agent of an earlier inbox, or none for a new one
     * @return array{InboxResource, Actor, list<string>}
     */
    private function agentShownQuestions(int $count, Actor|null $agent = null): array
    {
        $asker = $this->actor();
        $agent ??= $this->newActor();
        $inbox = $this->inboxWith($asker, $agent);
        $messageIds = [];

        foreach (range(1, $count) as $number) {
            $messageIds[] = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => "Q{$number}"])))->id;
        }

        $this->asActor($agent, fn () => $this->dispatch(new PresentMessagesCommand($inbox->id, $this->runOf($inbox, $agent)->id, $messageIds, self::TURN)));

        return [$inbox, $agent, $messageIds];
    }

    /**
     * Writes the agent's reply that ends the test turn.
     *
     * @param  InboxResource  $inbox
     * @param  Actor  $agent
     * @param  bool  $requiresQuestion
     * @return Option<MessageResource>
     */
    private function finish(InboxResource $inbox, Actor $agent, bool $requiresQuestion): Option
    {
        $command = new WriteTurnReplyCommand(
            $inbox->id,
            $this->runOf($inbox, $agent)->id,
            CreateMessageData::from(['body' => 'Done']),
            $requiresQuestion,
            None::create(),
            new Some(self::TURN),
        );

        return $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The reply command naming the message, with the space that ends it.
     */
    private function commandFor(string $inboxId, int $number): string
    {
        $inbox = strtoupper($inboxId);

        return "![reply:inbox={$inbox},message={$number}] ";
    }

    /**
     * Writes the agent's final words that end the turn.
     *
     * @param  InboxResource  $inbox
     * @param  Actor  $agent
     * @param  string  $words
     * @param  string  $turnId
     * @param  list<UploadedFile>  $files
     * @return Option<MessageResource>
     */
    private function finishWith(
        InboxResource $inbox,
        Actor $agent,
        string $words,
        string $turnId = self::TURN,
        array $files = [],
    ): Option {
        $data = CreateMessageData::from([
            'body' => $words,
            'files' => $files,
        ]);

        $command = new WriteTurnReplyCommand(
            $inbox->id,
            $this->runOf($inbox, $agent)->id,
            $data,
            false,
            None::create(),
            new Some($turnId),
        );

        return $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The message of the inbox, read through its inbox.
     */
    private function messageOf(string $inboxId, string $messageId): Message
    {
        $inbox = Inbox::query()->findOrFail($inboxId);

        return $inbox->getMessage($messageId);
    }

    /**
     * Records that the run's program wants to stop, and gives the id of the hook call.
     */
    private function recordedStop(DriverRun $run): string
    {
        $call = new HookCall('Stop', [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()))->id;
    }

    /**
     * Writes the agent's reply that ends the test turn, closed by the hook call.
     *
     * @param  InboxResource  $inbox
     * @param  Actor  $agent
     * @param  DriverRun  $run
     * @param  string  $hookId
     * @return Option<MessageResource>
     */
    private function closeWith(InboxResource $inbox, Actor $agent, DriverRun $run, string $hookId): Option
    {
        $command = new WriteTurnReplyCommand(
            $inbox->id,
            $run->id,
            CreateMessageData::from(['body' => 'Done']),
            false,
            turnId: new Some(self::TURN),
            closingHookId: new Some($hookId),
        );

        return $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * The agent's run in the inbox.
     */
    private function originOf(InboxResource $inbox, Actor $agent): RunOrigin
    {
        return RunOrigin::of($this->runOf($inbox, $agent));
    }

    /**
     * The agent's one run in the inbox, started the first time it is asked for.
     */
    private function runOf(InboxResource $inbox, Actor $agent): DriverRun
    {
        return $this->runs[$inbox->id] ??= $this->workInRun($agent, $inbox->id);
    }
}

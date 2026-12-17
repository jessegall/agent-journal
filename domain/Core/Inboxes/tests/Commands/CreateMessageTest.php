<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(CreateMessageCommand::class)]
final class CreateMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_writes_numbered_messages(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $this->recordEvents();

        $first = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'One']), None::create()));
        $second = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Two']), None::create()));

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame($writer->getKey(), $second->actorId);
        $this->assertRaised(MessageCreated::class, fn (MessageCreated $event) => $event->number === 2);
    }

    public function test_an_actor_outside_the_inbox_writes_too(): void
    {
        $writer = $this->actor();
        $inbox = $this->inboxWith();

        $message = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Hi']), None::create()));

        $this->assertSame($writer->getKey(), $message->actorId);
    }

    public function test_a_message_that_replies_on_purpose_answers_its_target_for_its_writer(): void
    {
        $asker = $this->actor();
        $answerer = $this->newActor();
        $inbox = $this->inboxWith($asker, $answerer);
        $question = $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Why?']), None::create()));

        $this->recordEvents();

        $answer = $this->asActor($answerer, fn () => $this->dispatch(
            new CreateMessageCommand($inbox->id, CreateMessageData::from(['body' => 'Because']), new Some($question->id)),
        ));

        $this->assertDatabaseHas('message_receipts', [
            'message_id' => $question->id,
            'actor_id' => $answerer->getKey(),
            'answer_id' => $answer->id,
        ]);

        $this->assertRaised(MessageCreated::class, fn (MessageCreated $event) => $event->deliberateTargetId->get() === $question->id);
    }
}

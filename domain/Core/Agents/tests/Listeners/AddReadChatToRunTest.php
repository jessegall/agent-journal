<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Listeners\AddReadChatToRun;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(AddReadChatToRun::class)]
final class AddReadChatToRunTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_turn_counts_for_each_chat_the_agent_read_a_message_of(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);

        $began = $inboxes->create(label: 'Work', members: [$user, $agent]);
        $other = $inboxes->create(label: 'Garden', members: [$user, $agent]);

        $run = $this->workInRun($agent, $began->id);
        $messageId = $this->asActor($user, static fn (): string => $inboxes->send($other->id, 'Close them all.')->id);

        $this->asActor($agent, static fn () => $inboxes->read($other->id, [$messageId => 1]));

        $this->assertSame(
            [InboxSubject::of($began->id), InboxSubject::of($other->id)],
            $run->refresh()->subjects(),
        );
    }

    public function test_an_agent_that_is_asked_by_another_counts_for_the_chats_of_that_one_at_any_depth(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        [$first, $second, $third] = [$this->agentActor(), $this->agentActor(), $this->agentActor()];

        $chat = $inboxes->create(label: 'Work', members: [$user, $first]);
        $between = $inboxes->create(label: 'First and second', members: [$first, $second]);
        $deeper = $inboxes->create(label: 'Second and third', members: [$second, $third]);

        $this->workInRun($first, $chat->id);
        $requestId = $this->asActor($first, static fn (): string => $inboxes->send($between->id, 'Look at the bikes.')->id);

        $run = $this->workInRun($second, $between->id);
        $this->asActor($second, static fn () => $inboxes->read($between->id, [$requestId => 1]));

        $this->assertSame([InboxSubject::of($between->id), InboxSubject::of($chat->id)], $run->refresh()->subjects());

        $passedOn = $this->asActor($second, static fn (): string => $inboxes->send($deeper->id, 'And at these.')->id);

        $deepest = $this->workInRun($third, $deeper->id);
        $this->asActor($third, static fn () => $inboxes->read($deeper->id, [$passedOn => 1]));

        $this->assertContains(InboxSubject::of($chat->id), $deepest->refresh()->subjects());
    }

    public function test_a_message_that_is_opened_again_in_a_later_turn_counts_there_too(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);

        $began = $inboxes->create(label: 'Work', members: [$user, $agent]);
        $other = $inboxes->create(label: 'Garden', members: [$user, $agent]);
        $messageId = $this->asActor($user, static fn (): string => $inboxes->send($other->id, 'Close them all.')->id);

        foreach (['the turn that reads it', 'a later turn'] as $turn) {
            $run = $this->workInRun($agent, $began->id);

            $this->asActor($agent, fn () => $this->dispatch(new ReadMessageCommand($other->id, $messageId)));

            $this->assertContains(InboxSubject::of($other->id), $run->refresh()->subjects(), $turn);
        }
    }
}

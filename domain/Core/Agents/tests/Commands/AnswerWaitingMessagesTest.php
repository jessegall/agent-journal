<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Commands\AnswerWaitingMessages\AnswerWaitingMessagesCommand;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerWaitingMessagesCommand::class)]
final class AnswerWaitingMessagesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsOutsiders;

    public function test_the_agent_answers_the_newest_message_that_waits_once_the_user_lets_it(): void
    {
        $agent = $this->agentOn($this->codexAccount('Reader'));
        $outsider = $this->outsider();
        $inboxId = $this->sharedInbox($outsider, $this->actor(), $agent)->id;

        $this->writeAs($outsider, $inboxId);

        $newestId = $this->writeAs($outsider, $inboxId);

        Queue::fakeExcept([DeliverMessage::class]);

        $this->from("/chats/{$inboxId}")
            ->post(ReaderActionAddress::of(AnswerWaitingMessagesCommand::class, $inboxId))
            ->assertRedirect("/chats/{$inboxId}");

        Queue::assertPushedTimes(ReplyToMessage::class, 1);

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $reply): bool => $reply->messageId === $newestId,
        );
    }

    public function test_each_agent_answers_its_newest_message_and_all_are_looked_up_together(): void
    {
        $account = $this->codexAccount('Reader');
        $agents = array_map(fn (): Actor => $this->agentOn($account), range(1, 3));
        $outsider = $this->outsider();
        $inboxId = $this->sharedInbox($outsider, $this->actor(), ...$agents)->id;

        $this->writeAs($outsider, $inboxId);

        $ofLastId = $this->writeAs($outsider, $inboxId);
        $ofOthersId = $this->writeAs($agents[2], $inboxId);

        Queue::fakeExcept([DeliverMessage::class]);

        $command = new AnswerWaitingMessagesCommand($inboxId);
        $queries = $this->queriesOn('messages', fn (): mixed => $this->dispatch($command));

        $this->assertCount(1, $queries);

        $answered = Queue::pushed(ReplyToMessage::class)->pluck('messageId', 'actorId')->all();

        $this->assertEqualsCanonicalizing([
            $agents[0]->actorId() => $ofOthersId,
            $agents[1]->actorId() => $ofOthersId,
            $agents[2]->actorId() => $ofLastId,
        ], $answered);
    }

    /**
     * Writes in the inbox as the actor, and gives the id of the message.
     */
    private function writeAs(Actor $actor, string $inboxId): string
    {
        return $this->asActor($actor, fn (): string => $this->domain(InboxesApi::class)->send($inboxId, 'Go on.')->id);
    }
}

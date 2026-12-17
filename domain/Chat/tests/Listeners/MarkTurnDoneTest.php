<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Override;
use PhpOption\None;

#[ListenerTest(MarkTurnDone::class)]
final class MarkTurnDoneTest extends EngineTestCase
{
    use SeedsToolCalls;

    private Actor $user;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->agent = $this->newActor();
        $this->chatId = $this->chatWithAgent('Talk');
    }

    public function test_the_reply_a_turn_ends_with_is_followed_by_one_done_mark(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->replyOfTurn($runId, $this->chatId, 'Done it');

        $this->assertSame(1, $this->doneCountIn($this->chatId));
    }

    public function test_a_message_the_agent_sends_into_another_chat_gets_no_done_mark(): void
    {
        $secondChatId = $this->chatWithAgent('Other');
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->createMessage($secondChatId, CreateMessageData::from(['body' => 'FYI'])));
        $this->replyOfTurn($runId, $secondChatId, 'Answered over there');

        $this->assertSame(0, $this->doneCountIn($secondChatId));
    }

    public function test_an_ordinary_message_of_the_agent_gets_no_done_mark(): void
    {
        $this->startChatRun($this->agent, $this->chatId);

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->createMessage($this->chatId, CreateMessageData::from(['body' => 'An answer'])));

        $this->assertSame(0, $this->doneCountIn($this->chatId));
    }

    public function test_a_stopped_run_s_reply_gets_no_done_mark(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->dispatch(new StopDriverRunCommand($runId));
        $this->replyOfTurn($runId, $this->chatId, 'Partly done');

        $this->assertSame(0, $this->doneCountIn($this->chatId));
    }

    public function test_a_reply_sent_again_writes_no_second_done_mark(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);
        $origin = new RunOrigin($runId, $this->agent->getKey(), InboxSubject::of($this->chatId));
        $messageId = $this->replyOfTurn($runId, $this->chatId, 'Done it');

        $this->app->make(Dispatcher::class)->dispatch(new TurnReplyWritten($this->chatId, $origin, $messageId, None::create(), []));

        $this->assertSame(1, $this->doneCountIn($this->chatId));
    }

    /**
     * A chat of the user and the agent; gives its id.
     */
    private function chatWithAgent(string $label): string
    {
        $members = [
            $this->user,
            $this->agent,
        ];

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => $label]), $members)->id;
    }

    /**
     * Writes the reply the run's turn ended with in the chat, as the agent; gives the message's id.
     */
    private function replyOfTurn(string $runId, string $chatId, string $body): string
    {
        $origin = new RunOrigin($runId, $this->agent->getKey(), InboxSubject::of($this->chatId));
        $data = CreateMessageData::from(['body' => $body]);

        return $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->createTurnReply($chatId, $origin, None::create(), $data))->id;
    }

    /**
     * How many done marks the chat holds.
     */
    private function doneCountIn(string $chatId): int
    {
        return DB::table('chat_marks')->where('inbox_id', $chatId)->where('mark_key', MarkRegistry::DONE)->count();
    }
}

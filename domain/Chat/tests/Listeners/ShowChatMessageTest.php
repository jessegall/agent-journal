<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Http\Live\LiveGroup;
use Domain\Chat\Broadcasts\ChatDeliveryShown;
use Domain\Chat\Broadcasts\ChatMessageShown;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Listeners\ShowChatMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowChatMessage::class)]
final class ShowChatMessageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $viewer;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agent only writes here; it is not started.
        Queue::fake([ReplyToMessage::class]);

        $this->viewer = $this->actor();
        $this->agent = $this->agentActor();
        $this->chatId = $this->openInbox('Talk', [$this->viewer, $this->agent])->id;
    }

    public function test_a_line_of_the_agent_comes_as_a_visit_shows_it_and_no_part_of_the_page_reads_again(): void
    {
        $listeners = $this->get("/chats/{$this->chatId}")->viewData('page')['liveProps'];
        $created = [];

        Event::listen(static function (MessageCreated $event) use (&$created): void {
            $created[] = $event;
        });

        $inboxes = $this->domain(InboxesApi::class);

        Event::fake([ChatMessageShown::class]);

        $this->asActor($this->agent, fn () => $inboxes->send($this->chatId, 'The **tests** pass.'));

        $shown = self::newest(ChatMessageShown::class);

        $this->assertSame($this->viewer->actorId(), $shown->viewerId);
        $this->assertTrue($shown->missedReply->isEmpty());

        $names = array_map(static fn (string $name): string => ".{$name}", LiveGroup::broadcastNamesOf($created[0]));

        foreach (['newestEntries', 'missedReplies', 'agentBar', 'layout'] as $value) {
            $events = array_merge(...array_column($listeners[$value]['listeners'], 'events'));

            $this->assertSame([], array_intersect($names, $events), "{$value} is read again for it.");
        }

        $entries = $this->get("/chats/{$this->chatId}")->viewData('page')['props']['entries']['items'];
        $sent = json_decode((string) json_encode($shown->broadcastWith()['entry']), true);

        $this->assertSame(array_last($entries), $sent);
    }

    public function test_an_answer_to_the_viewer_comes_with_its_missed_line_and_the_new_mark_of_the_question(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $question = $inboxes->send($this->chatId, 'Did it pass?');

        Event::fake([ChatMessageShown::class, ChatDeliveryShown::class]);

        $answer = $this->asActor(
            $this->agent,
            fn () => $inboxes->send($this->chatId, 'It did.', new Some($question->id)),
        );

        $shown = self::newest(ChatMessageShown::class);
        $delivery = self::newest(ChatDeliveryShown::class);

        $missedReplies = $this->get("/chats/{$this->chatId}")->viewData('page')['props']['missedReplies'];

        $this->assertTrue($shown->entry->isMissed);
        $this->assertSame([$answer->id], array_column($missedReplies, 'id'));
        $this->assertSame($missedReplies[0], $shown->broadcastWith()['missedReply']);
        $this->assertSame([$question->id, false], [$delivery->messageId, $delivery->isReadByViewer]);
    }

    public function test_a_line_the_agent_changes_comes_anew_and_what_the_viewer_writes_is_read_by_the_page(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $line = $this->asActor($this->agent, fn () => $inboxes->send($this->chatId, 'Two fail.'));

        Event::fake([ChatMessageShown::class]);

        $this->asActor($this->agent, fn () => $this->dispatch(
            new UpdateMessageCommand($this->chatId, $line->id, UpdateMessageData::new('One fails.')),
        ));

        $this->assertSame([$line->id, 'One fails.'], [
            self::newest(ChatMessageShown::class)->entry->id,
            self::newest(ChatMessageShown::class)->entry->text,
        ]);

        $inboxes->send($this->chatId, 'Which one?');

        Event::assertDispatchedTimes(ChatMessageShown::class, 1);
    }

    public function test_a_line_too_big_to_send_goes_without_its_words_so_the_page_reads_it(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $long = str_repeat('Words. ', intdiv(ChatStepShown::ENTRY_BYTES_LIMIT, 4));

        Event::fake([ChatMessageShown::class]);

        $this->asActor($this->agent, fn () => $inboxes->send($this->chatId, $long));

        $this->assertSame(['inboxId' => $this->chatId], self::newest(ChatMessageShown::class)->broadcastWith());
    }

    /**
     * The newest broadcast of the class.
     *
     * @template TBroadcast of object
     *
     * @param  class-string<TBroadcast>  $class
     * @return TBroadcast
     */
    private static function newest(string $class): object
    {
        return Event::dispatched($class)->last()[0];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Engine\Sessions\RunTextKeeper;
use App\Engine\Sessions\TurnTextStream;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Entries\ChatEntryCursor;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Chat\Tests\Support\PlaysWrittenTurns;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Support\Header;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatEntriesDataResolver::class)]
final class ChatEntriesDataResolverTest extends EngineTestCase
{
    use PlaysWrittenTurns;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * Enough messages for three pages.
     */
    private const int MESSAGE_COUNT = 2 * ChatEntryPager::PAGE_SIZE + 5;

    /**
     * Leaves out the search for the records each message names, which runs in the queue and shows on no page here.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([MentionLinker::class]);
    }

    public function test_a_chat_that_is_read_opens_at_its_newest_entries_and_goes_back_page_by_page(): void
    {
        $chatId = $this->chatWith($this->actor());

        $this->writeHistory($chatId, self::MESSAGE_COUNT);

        $newest = $this->entriesOf($chatId);
        $older = $this->entriesOf($chatId, ChatEntryCursor::olderThan($newest['items'][0]['position']));
        $oldest = $this->entriesOf($chatId, ChatEntryCursor::olderThan($older['items'][0]['position']));

        $this->assertTrue($newest['isAtEnd']);

        $expected = self::messageTexts(self::MESSAGE_COUNT);
        $actual = array_column([...$oldest['items'], ...$older['items'], ...$newest['items']], 'text');

        $this->assertSame($expected, $actual);

        $this->assertNull($oldest['previousPosition']);
    }

    public function test_a_page_whose_messages_were_all_deleted_since_still_leads_to_the_pages_beside_it(): void
    {
        $inboxId = $this->chatWith($this->actor());

        $this->writeHistory($inboxId, self::MESSAGE_COUNT);

        $newest = $this->entriesOf($inboxId);
        $cursor = ChatEntryCursor::fromText(ChatEntryCursor::olderThan($newest['items'][0]['position']));
        $inbox = $this->domain(InboxesApi::class)->findMany(InboxFilters::all()->withMembers()->only($inboxId))->sole();
        $page = $this->app->make(ChatEntryPager::class)->at($inbox, $cursor);

        foreach ($page->messageIds() as $messageId) {
            $this->dispatch(new DeleteMessageCommand($inboxId, $messageId));
        }

        $entries = $this->app->make(ChatEntryReader::class)->listOf($inbox, $page);

        $this->assertSame([], $entries->items);

        $expected = ChatEntryCursor::olderThan($page->firstPosition()->get()->toText());

        $this->assertSame(
            $expected,
            $entries->scroll()->getPreviousPage(),
        );

        $newerThan = ChatEntryCursor::newerThan($page->lastPosition()->get()->toText());

        $this->assertSame(
            $newerThan,
            $entries->scroll()->getNextPage(),
        );
    }

    public function test_entries_of_one_time_keep_one_order_and_none_is_lost_between_pages(): void
    {
        $this->freezeTime();

        $chatId = $this->chatWith($this->actor());

        $this->writeHistory($chatId, ChatEntryPager::PAGE_SIZE);
        $this->markChat($chatId);
        $this->writeMessages($chatId, 5);

        $newest = $this->entriesOf($chatId);
        $older = $this->entriesOf($chatId, ChatEntryCursor::olderThan($newest['items'][0]['position']));
        $ids = array_column([...$older['items'], ...$newest['items']], 'id');

        $this->assertCount(ChatEntryPager::PAGE_SIZE + 6, array_unique($ids));
    }

    public function test_what_an_agent_writes_in_one_turn_stands_between_what_came_into_the_chat_meanwhile(): void
    {
        Queue::fake([MentionLinker::class, ReplyToMessage::class]);

        $agent = $this->agentActor();
        $chatId = $this->chatWith($this->actor(), $agent);
        $run = $this->openRunIn($chatId, $agent);

        $this->travel(10)->seconds();
        $this->handleToolUse($run, 'I look at the folder.', secondsAgo: 1);

        $this->travel(10)->seconds();
        $this->markChat($chatId);
        $this->travel(10)->seconds();
        $this->handleToolUse($run, 'It was written before the mark.', secondsAgo: 11);

        $this->travel(10)->seconds();
        $this->handleToolUse($run, 'It is full.', secondsAgo: 2);
        $this->writeMessages($chatId, 1, 'Question');

        $this->travel(10)->seconds();
        $this->asActor($agent, fn (): MessageHeader => $this->writeMessages($chatId, 1, 'Reply'));

        $order = [
            'I look at the folder.',
            'It was written before the mark.',
            ChatMarkType::Working->label().' Reading',
            'It is full.',
            'Question 1',
            'Reply 1',
        ];

        // The steps of the agent stand between them too.
        $texts = array_column($this->entriesOf($chatId)['items'], 'text');

        $this->assertSame($order, array_values(array_intersect($texts, $order)));
    }

    public function test_a_text_has_one_place_while_the_agent_writes_it_and_once_it_is_saved(): void
    {
        Queue::fake([MentionLinker::class, ReplyToMessage::class]);

        $agent = $this->agentActor();
        $user = $this->actor();
        $chatId = $this->chatWith($user, $agent);
        $run = $this->openRunIn($chatId, $agent);
        $origin = DriverRun::query()->findOrFail($run->id)->origin();
        $texts = $this->app->make(RunTextLog::class);

        $this->freezeSecond();

        $texts->add($origin, RunTextPieceData::new('story', 0, 'Once upon'));

        $this->travel(300)->milliseconds();
        $this->writeMessages($chatId, 2, 'In between');
        $this->travel(300)->milliseconds();

        $texts->add($origin, RunTextPieceData::new('story', 1, ' a time.'));

        $live = $this->get(route('chats.show', $chatId));
        $place = $live->inertiaProps('agentText.replies.0.position');
        $below = array_column($live->inertiaProps('entries')['items'], 'position');

        $this->assertLessThan(min($below), $place);

        $this->travel(300)->milliseconds();
        $this->handleToolUse($run, 'It is there.', secondsAgo: 0);

        $entries = array_slice($this->entriesOf($chatId)['items'], 0, 3);

        $this->assertSame(['Once upon a time.', 'In between 1', 'In between 2'], array_column($entries, 'text'));
        $this->assertStringStartsWith($place, $entries[0]['position']);
    }

    public function test_each_text_of_a_turn_on_the_server_stands_where_the_agent_wrote_it_live_and_after_a_reload(): void
    {
        Queue::fake([MentionLinker::class, ReplyToMessage::class]);
        Event::fake([ChatAgentWordsWritten::class]);

        $agent = $this->agentActor();
        $user = $this->actor();
        $chatId = $this->chatWith($user, $agent);
        $origin = DriverRun::query()->findOrFail($this->openRunIn($chatId, $agent)->id)->origin();
        $texts = $this->app->make(RunTextLog::class);
        $stream = new TurnTextStream($origin, [$this->app->make(AgentTextFeed::class), new RunTextKeeper($texts)]);
        $sessions = $this->createStub(SessionRunner::class);

        $say = static function (string $words) use ($stream): void {
            $stream->start(DriverTextType::Reply);
            $stream->add($words);
            $stream->finish();
        };

        $sessions->method('request')->willReturnCallback(function () use ($origin, $chatId, $user, $say, $texts): Option {
            $this->playTurn($origin, $chatId, $user->actorId(), $say);

            return new Some(new TurnReply($origin, $texts->textsOf($origin), new Some(self::LAST_WORDS)));
        });

        $this->app->instance(SessionRunner::class, $sessions);

        $runner = $this->app->make(InboxTurnRunner::class);
        $settings = $runner->settingsOf($agent->actorId(), $chatId);

        $this->asActor($agent, static fn () => $runner->run($agent->actorId(), $chatId, $settings, 'Install it.', []));

        $this->assertStandsInOrder($chatId);
    }

    public function test_an_entry_written_for_another_agent_names_that_agent(): void
    {
        $chatId = $this->chatWith($this->actor());
        $asker = $this->agentActor();
        $copy = new Some(new MessageCopy(writtenForActorId: new Some($asker->actorId())));

        $this->domain(InboxesApi::class)->send($chatId, 'On it.', copy: $copy);

        $entry = $this->entriesOf($chatId)['items'][0];

        $this->assertNotEmpty($entry['writtenFor']['name']);
    }

    public function test_a_chat_opens_at_its_newest_and_takes_all_but_the_replies_the_viewer_missed_as_read(): void
    {
        $writer = $this->newActor();
        $viewer = $this->actor();
        $chatId = $this->chatWith($viewer, $writer);
        $question = $this->writeMessages($chatId, 1, 'Question');

        $replies = $this->asActor($writer, function () use ($chatId, $question): array {
            $first = $this->reply($chatId, $question);
            $second = $this->reply($chatId, $question);

            $this->writeHistory($chatId, 2 * ChatEntryPager::PAGE_SIZE, 'New');

            return [$first->id, $second->id];
        });

        $entries = $this->entriesOf($chatId);

        $this->assertNull($entries['openedAtKey']);
        $this->assertTrue($entries['isAtEnd']);
        $this->assertSame($replies, $this->unreadIdsOf($chatId, $viewer));
    }

    public function test_the_page_lists_every_missed_reply_the_oldest_first(): void
    {
        $writer = $this->newActor();
        $chatId = $this->chatWith($this->actor(), $writer);
        $question = $this->writeMessages($chatId, 1, 'Question');

        $replies = $this->asActor($writer, function () use ($chatId, $question): array {
            $first = $this->reply($chatId, $question);

            $this->writeHistory($chatId, 2 * ChatEntryPager::PAGE_SIZE, 'New');

            return [$first->id, $this->reply($chatId, $question)->id];
        });

        $missed = $this->get(route('chats.show', $chatId))->inertiaProps('missedReplies');

        $this->assertSame($replies, array_column($missed, 'id'));
        $this->assertSame(['Answer', 'Answer'], array_column($missed, 'text'));
    }

    public function test_a_reply_among_the_newest_messages_stays_missed_when_the_chat_opens(): void
    {
        $writer = $this->newActor();
        $chatId = $this->chatWith($this->actor(), $writer);
        $question = $this->writeMessages($chatId, 1, 'Question');
        $reply = $this->asActor($writer, fn (): MessageHeader => $this->reply($chatId, $question));

        $entries = $this->entriesOf($chatId);

        $missed = array_filter($entries['items'], static fn (array $entry): bool => $entry['isMissed']);

        $this->assertNull($entries['openedAtKey']);
        $this->assertSame([$reply->id], array_values(array_column($missed, 'id')));
    }

    public function test_an_important_message_stays_missed_without_its_tag_when_the_chat_opens(): void
    {
        $writer = $this->agentActor();
        $viewer = $this->actor();
        $chatId = $this->chatWith($viewer, $writer);

        $important = $this->asActor($writer, function () use ($chatId): MessageHeader {
            $inboxes = $this->domain(InboxesApi::class);

            $inboxes->send($chatId, 'Working on it');

            return $inboxes->send($chatId, "![[Important]]\nThe disk is full");
        });

        $entries = $this->entriesOf($chatId);
        $missed = $this->get(route('chats.show', $chatId))->inertiaProps('missedReplies');

        $this->assertSame([false, true], array_column($entries['items'], 'isImportant'));
        $this->assertSame('The disk is full', $entries['items'][1]['text']);
        $this->assertSame([$important->id], $this->unreadIdsOf($chatId, $viewer));
        $this->assertSame([$important->id], array_column($missed, 'id'));
    }

    public function test_an_open_page_that_reads_its_entries_again_gets_the_newest_also_with_a_missed_reply_above(): void
    {
        $writer = $this->newActor();
        $chatId = $this->chatWith($this->actor(), $writer);
        $question = $this->writeMessages($chatId, 1, 'Question');

        $this->asActor($writer, function () use ($chatId, $question): void {
            $this->reply($chatId, $question);

            $this->writeHistory($chatId, 2 * ChatEntryPager::PAGE_SIZE, 'New');
        });

        $this->assertTrue($this->entriesAgainOf($chatId)['isAtEnd']);
    }

    public function test_a_chat_with_many_unread_messages_opens_at_its_newest_and_takes_all_of_them_as_read(): void
    {
        $writer = $this->newActor();
        $viewer = $this->actor();
        $chatId = $this->chatWith($viewer, $writer);

        $this->asActor($writer, fn () => $this->writeHistory($chatId, ChatEntryPager::PAGE_SIZE + 10, 'New'));

        $inboxes = $this->domain(InboxesApi::class);
        $filters = MessageFilters::inInbox($chatId)->unreadBy($viewer);

        $this->assertCount(ChatEntryPager::PAGE_SIZE + 10, $inboxes->findMessages($filters, new MessageHeaders()));

        $first = $this->entriesOf($chatId);
        $lastUnread = self::messageTexts(ChatEntryPager::PAGE_SIZE + 10, 'New');

        $this->assertTrue($first['isAtEnd']);
        $this->assertSame(end($lastUnread), end($first['items'])['text']);
        $this->assertNull($first['openedAtKey']);
        $this->assertCount(0, $inboxes->findMessages($filters, new MessageHeaders()));
    }

    public function test_a_chat_opens_around_a_message_named_in_its_address_and_not_around_one_of_another_chat(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatWith($actor);
        $otherId = $this->chatWith($actor);

        $this->writeMessages($chatId, 5, 'Old');

        $old = $this->entriesOf($chatId)['items'][2];

        $this->writeHistory($chatId, ChatEntryPager::PAGE_SIZE * 2);

        $around = $this->entriesOf($chatId, message: $old['id']);

        $this->assertContains($old['text'], array_column($around['items'], 'text'));
        $this->assertSame($old['id'], $around['openedAtKey']);
        $this->assertFalse($around['isAtEnd']);
        $this->assertSame([], $this->entriesOf($otherId, message: $old['id'])['items']);
    }

    public function test_a_position_of_another_chat_shows_nothing_of_that_chat(): void
    {
        $actor = $this->actor();
        $first = $this->chatWith($actor);
        $second = $this->chatWith($actor);

        $this->writeMessages($first, 3, 'First');
        $this->writeMessages($second, 3, 'Second');

        $position = $this->entriesOf($second)['items'][2]['position'];

        $page = $this->entriesOf($first, ChatEntryCursor::olderThan($position));

        $this->assertSame(self::messageTexts(3, 'First'), array_column($page['items'], 'text'));
    }

    public function test_a_cursor_that_is_not_whole_is_refused(): void
    {
        $chatId = $this->chatWith($this->actor());

        $this->assertThrows(fn () => $this->entriesOf($chatId, 'older:yesterday'), ValidationException::class);
    }

    public function test_a_reply_shows_the_message_it_is_to_when_that_stands_on_another_page(): void
    {
        $chatId = $this->chatWith($this->actor());
        $first = $this->writeMessages($chatId, 1);

        $this->writeHistory($chatId, ChatEntryPager::PAGE_SIZE);

        $this->domain(InboxesApi::class)->send($chatId, 'Answer', new Some($first->id));

        $items = $this->entriesOf($chatId)['items'];

        $this->assertSame(self::messageTexts(1)[0], end($items)['replyTo']['text']);
    }

    public function test_a_long_chat_takes_as_many_queries_as_a_short_one(): void
    {
        $actor = $this->actor();
        $short = $this->chatWith($actor);
        $long = $this->chatWith($actor);

        $this->writeMessages($short, 3);
        $this->writeHistory($long, self::MESSAGE_COUNT);

        $this->entriesOf($short);

        $this->assertSame($this->queryCountOf($short), $this->queryCountOf($long));
    }

    public function test_a_message_of_an_agent_that_is_gone_keeps_the_name_of_its_writer(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->chatWith($this->actor(), $agent);

        $this->asActor($agent, fn () => $this->writeMessages($chatId, 1));
        $this->dispatch(new DeleteAgentCommand($agent->id, new DeleteAgentData()));

        $this->assertSame($agent->name(), $this->entriesOf($chatId)['items'][0]['author']['name']);
    }

    /**
     * The entries an open page of the chat gets when it reads them again.
     *
     * @param  string  $chatId
     * @return array<string, mixed>
     */
    private function entriesAgainOf(string $chatId): array
    {
        $address = route('chats.show', $chatId);
        $page = $this->get($address)->viewData('page');

        $headers = [
            Header::VERSION => $page['version'],
            Header::PARTIAL_COMPONENT => $page['component'],
            Header::PARTIAL_ONLY => 'entries',
        ];

        return $this->get($address, $headers)->viewData('page')['props']['entries'];
    }

    /**
     * An answer of the acting actor to the message.
     */
    private function reply(string $chatId, MessageHeader $question): MessageHeader
    {
        return $this->domain(InboxesApi::class)->send($chatId, 'Answer', new Some($question->id));
    }

    /**
     * The ids of the messages the actor has not read, the first written first.
     *
     * @param  string  $chatId
     * @param  Actor  $actor
     * @return list<string>
     */
    private function unreadIdsOf(string $chatId, Actor $actor): array
    {
        $filters = MessageFilters::inInbox($chatId)->unreadBy($actor);

        $messages = $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders());

        return $messages->sortBy('number')->keys()->all();
    }

    /**
     * A chat of the actors, by its id.
     */
    private function chatWith(Actor ...$actors): string
    {
        return $this->openInbox('Talk', array_values($actors))->id;
    }

    /**
     * Writes messages with a number behind the word, and gives back the last.
     */
    private function writeMessages(string $chatId, int $count, string $word = 'Message'): MessageHeader
    {
        $inboxes = $this->domain(InboxesApi::class);

        foreach (self::messageTexts($count, $word) as $text) {
            $message = $inboxes->send($chatId, $text);
        }

        return $message;
    }

    /**
     * Puts messages of the acting actor in the chat with a number behind the word, all at once and without telling
     * anyone, unread by its other members.
     */
    #[WritesRecords('a history of more than a page, which is only read and takes seconds to send message by message')]
    private function writeHistory(string $chatId, int $count, string $word = 'Message'): void
    {
        $writerId = $this->current()->actor()->actorId();
        $last = (int) DB::table('messages')->where('inbox_id', $chatId)->max('number');
        $records = [];
        $writtenAt = now()->format('Y-m-d H:i:s.u');

        foreach (self::messageTexts($count, $word) as $index => $text) {
            $records[] = [
                'id' => strtolower((string) Str::ulid()),
                'inbox_id' => $chatId,
                'actor_id' => $writerId,
                'number' => $last + $index + 1,
                'body' => $text,
                'created_at' => $writtenAt,
                'updated_at' => $writtenAt,
            ];
        }

        $readerIds = DB::table('inbox_members')
            ->where('inbox_id', $chatId)
            ->where('actor_id', '!=', $writerId)
            ->pluck('actor_id');

        $awaited = $readerIds->crossJoin(array_column($records, 'id'))->map(static fn (array $pair): array => [
            'id' => strtolower((string) Str::ulid()),
            'message_id' => $pair[1],
            'inbox_id' => $chatId,
            'actor_id' => $pair[0],
            'created_at' => now(),
        ]);

        DB::table('messages')->insert($records);
        DB::table('awaited_readers')->insert($awaited->all());
    }

    /**
     * The texts writeMessages and writeHistory write.
     *
     * @param  int  $count
     * @param  string  $word
     * @return list<string>
     */
    private static function messageTexts(int $count, string $word = 'Message'): array
    {
        return array_map(static fn (int $number): string => "{$word} {$number}", range(1, $count));
    }

    /**
     * Puts a mark in the chat.
     */
    private function markChat(string $chatId): void
    {
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reading');

        $this->dispatch(new CreateChatMarkCommand($chatId, $data));
    }

    /**
     * A run in which the agent works in the chat.
     */
    private function openRunIn(string $chatId, Actor $agent): DriverRunResource
    {
        $command = new CreateDriverRunCommand(
            $agent->actorId(),
            $chatId,
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
        );

        return $this->dispatch($command);
    }

    /**
     * Has a worker handle that the agent wants to read a file, after it wrote the line.
     */
    private function handleToolUse(DriverRunResource $run, string $line, int $secondsAgo): void
    {
        $hookId = (string) Str::ulid();

        $payload = [
            'hook_event_name' => 'PreToolUse',
            'tool_name' => 'Read',
            'tool_input' => ['file_path' => '/app/README.md'],
            'tool_use_id' => $hookId,
            'journal_texts' => [[
                'id' => $hookId,
                'text' => $line,
                'secondsAgo' => $secondsAgo,
            ]],
        ];

        $event = new HookEvent($hookId, $run->id, $payload, HookResponse::neutral());

        $this->seedHookEvent($run->actorId, $event);

        $this->app->make(HookEventRunner::class)->run($run->actorId);
    }

    /**
     * The entries the chat's page sends for the cursor or around the message.
     *
     * @param  string  $chatId
     * @param  string|null  $cursor
     * @param  string|null  $message
     * @return array<string, mixed>
     */
    private function entriesOf(string $chatId, string|null $cursor = null, string|null $message = null): array
    {
        $address = route('chats.show', [
            'inbox' => $chatId,
            ChatEntryListData::PAGE_NAME => $cursor,
            'message' => $message,
        ]);

        return $this->get($address)->inertiaProps('entries');
    }

    /**
     * How many queries the chat's page takes.
     */
    private function queryCountOf(string $chatId): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->entriesOf($chatId);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}

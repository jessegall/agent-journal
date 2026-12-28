<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\MarkWorkMessage\MarkWorkMessageCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Str;
use Inertia\Support\Header;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(NewestChatEntriesDataResolver::class)]
final class NewestChatEntriesDataResolverTest extends EngineTestCase
{
    use ReadsLiveEvents;
    use SeedsInbox;

    public function test_a_read_without_a_cursor_brings_the_whole_newest_page_and_a_cursor(): void
    {
        $chatId = $this->chat();
        $messages = $this->writeMessages($chatId, 3);

        $newest = $this->newestOf($chatId);

        $this->assertSame(self::idsOf($messages), array_column($newest['items'], 'id'));
        $this->assertSame(self::idsOf($messages), $newest['keptIds']);
        $this->assertStringStartsWith($chatId, $newest['changeCursor']);
    }

    public function test_a_read_with_a_cursor_brings_nothing_when_nothing_changed(): void
    {
        $chatId = $this->chat();
        $messages = $this->writeMessages($chatId, 3);

        $newest = $this->newestOf($chatId, $this->cursorOf($chatId));

        $this->assertSame([], $newest['items']);
        $this->assertSame(self::idsOf($messages), $newest['keptIds']);
    }

    public function test_a_new_message_and_an_edited_one_come_alone(): void
    {
        $chatId = $this->chat();
        [$edited] = $this->writeMessages($chatId, 3);
        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $this->dispatch(new UpdateMessageCommand($chatId, $edited->id, UpdateMessageData::new('Edited')));

        $new = $this->domain(InboxesApi::class)->send($chatId, 'New');

        $items = $this->newestOf($chatId, $cursor)['items'];

        $this->assertSame([$edited->id, $new->id], array_column($items, 'id'));
        $this->assertSame('Edited', $items[0]['text']);
    }

    public function test_a_message_read_by_another_member_comes_alone(): void
    {
        $reader = $this->newActor();
        $chatId = $this->chat($reader);
        [, $read] = $this->writeMessages($chatId, 3);
        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($reader, fn () => $inboxes->read([$chatId], [$read->id => $read->version]));

        $this->assertSame([$read->id], $this->changedIdsOf($chatId, $cursor));
    }

    public function test_a_reaction_given_and_one_taken_away_each_bring_their_message(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $this->chat();
        [$given, $taken] = $this->writeMessages($chatId, 3);

        $inboxes->addReaction($chatId, $taken->id, Reaction::cases()[0]);

        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $inboxes->addReaction($chatId, $given->id, Reaction::cases()[0]);

        $inboxes->removeReaction($chatId, $taken->id, Reaction::cases()[0]);

        $this->assertSame([$given->id, $taken->id], $this->changedIdsOf($chatId, $cursor));
    }

    public function test_a_mark_that_changes_comes_alone(): void
    {
        $chatId = $this->chat();

        $this->writeMessages($chatId, 2);

        $mark = $this->markChat($chatId, CreateChatMarkData::new(ChatMarkType::Using, 'mcp__journal__search'));
        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $result = UpdateChatMarkData::new(MarkDetailType::Result->value, '3');

        $this->dispatch(new UpdateChatMarkCommand($mark->id, $result));

        $this->assertSame([$mark->id], $this->changedIdsOf($chatId, $cursor));
    }

    public function test_a_message_and_a_mark_that_are_gone_are_no_longer_kept(): void
    {
        $chatId = $this->chat();
        [$deleted, $kept] = $this->writeMessages($chatId, 2);
        $mark = $this->markChat($chatId, CreateChatMarkData::new(ChatMarkType::Working, 'Reading'));
        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $this->dispatch(new DeleteMessageCommand($chatId, $deleted->id));
        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        $newest = $this->newestOf($chatId, $cursor);

        $this->assertSame([], $newest['items']);
        $this->assertSame([$kept->id], $newest['keptIds']);
    }

    public function test_a_mark_with_nothing_to_show_is_not_kept_so_no_page_waits_for_it(): void
    {
        $chatId = $this->chat();
        [$message] = $this->writeMessages($chatId, 1);
        $gone = (string) Str::ulid();

        $this->dispatch(new MarkWorkMessageCommand($chatId, $gone));

        $this->assertSame([$message->id], $this->newestOf($chatId)['keptIds']);
        $this->assertSame([$message->id], $this->newestOf($chatId, $this->cursorOf($chatId))['keptIds']);
    }

    public function test_a_cursor_older_than_the_newest_page_brings_the_whole_page(): void
    {
        $chatId = $this->chat();

        $this->writeMessages($chatId, 3);

        $cursor = $this->cursorOf($chatId);

        $this->travel(1)->minutes();

        $this->writeMessages($chatId, ChatEntryPager::PAGE_SIZE + 1);

        $newest = $this->newestOf($chatId, $cursor);

        $this->assertCount(ChatEntryPager::PAGE_SIZE, $newest['items']);
        $this->assertNotNull($newest['previousPosition']);
    }

    public function test_an_unknown_cursor_one_of_another_chat_and_one_of_other_members_bring_the_whole_page(): void
    {
        $chatId = $this->chat();
        $secondChatId = $this->chat();

        $this->writeMessages($chatId, 2);
        $this->writeMessages($secondChatId, 1);

        $lastCursor = $this->cursorOf($chatId);

        $this->assertWholePage($this->newestOf($chatId, 'yesterday'));
        $this->assertWholePage($this->newestOf($chatId, $this->cursorOf($secondChatId)));

        $this->dispatch(new AddInboxMemberCommand($chatId, $this->newActor()->actorId()));

        $this->assertWholePage($this->newestOf($chatId, $lastCursor));
    }

    public function test_only_who_reads_along_reads_again_for_a_step(): void
    {
        // The owner of the journal may read along in every chat.
        $owner = $this->actingOwner();
        $own = $this->openInbox('Talk', [$owner])->id;
        $ofOthers = $this->openInbox('Talk', [$this->newActor(), $this->newActor()])->id;

        $this->assertNotContains($this->stepEventAt($own), $this->newestEventsOf($own));
        $this->assertContains($this->stepEventAt($ofOthers), $this->newestEventsOf($ofOthers));
    }

    /**
     * The broadcast of a step in the chat.
     */
    private function stepEventAt(string $chatId): string
    {
        $place = RecordReference::to(Inbox::class, $chatId);

        return ltrim(DataResolver::broadcastNameAt(ChatStepEvent::class, $place), '.');
    }

    /**
     * The broadcasts after which the page reads the newest entries again.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    private function newestEventsOf(string $chatId): array
    {
        return $this->liveEventsOf(route('chats.show', $chatId), 'newestEntries');
    }

    /**
     * A chat of the viewer and the others, by its id.
     */
    private function chat(Actor ...$others): string
    {
        $viewer = $this->current()->acting()->getOrCall($this->actor(...));

        return $this->openInbox('Talk', [$viewer, ...$others])->id;
    }

    /**
     * Writes the messages, the first first, and gives them back.
     *
     * @param  string  $chatId
     * @param  int  $count
     * @return list<MessageHeader>
     */
    private function writeMessages(string $chatId, int $count): array
    {
        $inboxes = $this->domain(InboxesApi::class);

        return array_map(
            static fn (int $number): MessageHeader => $inboxes->send($chatId, "Message {$number}"),
            range(1, $count),
        );
    }

    /**
     * Puts the mark in the chat.
     */
    private function markChat(string $chatId, CreateChatMarkData $data): ChatMarkResource
    {
        return $this->dispatch(new CreateChatMarkCommand($chatId, $data));
    }

    /**
     * The cursor a page holds that read the newest entries a while after they were written.
     */
    private function cursorOf(string $chatId): string
    {
        $this->travel(1)->minutes();

        return $this->newestOf($chatId)['changeCursor'];
    }

    /**
     * The ids of the entries a read with the cursor brings.
     *
     * @param  string  $chatId
     * @param  string  $cursor
     * @return list<string>
     */
    private function changedIdsOf(string $chatId, string $cursor): array
    {
        return array_column($this->newestOf($chatId, $cursor)['items'], 'id');
    }

    /**
     * What a live read of the newest entries of the chat's page brings, sent with the cursor or without one.
     *
     * @param  string  $chatId
     * @param  string|null  $cursor
     * @return array<string, mixed>
     */
    private function newestOf(string $chatId, string|null $cursor = null): array
    {
        $address = route('chats.show', $chatId);
        $page = $this->get($address)->viewData('page');

        $headers = [
            Header::VERSION => $page['version'],
            Header::PARTIAL_COMPONENT => $page['component'],
            Header::PARTIAL_ONLY => 'newestEntries',
            ChatRequest::CHANGE_CURSOR_HEADER => $cursor,
        ];

        return $this->get($address, array_filter($headers))->viewData('page')['props']['newestEntries'];
    }

    /**
     * Asserts that the read brought every entry of the newest page.
     *
     * @param  array<string, mixed>  $newest
     */
    private function assertWholePage(array $newest): void
    {
        $this->assertNotSame([], $newest['items']);
        $this->assertSame($newest['keptIds'], array_column($newest['items'], 'id'));
    }

    /**
     * The ids of the messages.
     *
     * @param  list<MessageHeader>  $messages
     * @return list<string>
     */
    private static function idsOf(array $messages): array
    {
        return array_column($messages, 'id');
    }
}

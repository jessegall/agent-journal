<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Models;

use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[TestSubject(ChatMark::class)]
final class ChatMarkTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsDockItems;

    public function test_only_the_newest_steps_stay_and_every_other_mark_is_kept(): void
    {
        $chat = $this->chat();

        $this->mark($chat, ChatMarkType::Working, 'working');
        $this->mark($chat, ChatMarkType::Using, 'first');
        $this->mark($chat, ChatMarkType::Activity, 'second');
        $this->mark($chat, ChatMarkType::Using, 'third');

        $this->pruneKeeping(ChatMark::KEPT, 2);

        $this->assertSame(
            ['working', 'second', 'third'],
            ChatMark::query()->orderBy('id')->toBase()->pluck('subject')->all(),
        );
    }

    public function test_a_chat_still_reads_page_by_page_from_a_step_that_is_gone(): void
    {
        $chat = $this->chat();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($chat->id, 'before');

        $this->travel(1)->seconds();

        $gone = $this->mark($chat, ChatMarkType::Using, 'gone');

        $this->travel(1)->seconds();

        $inboxes->send($chat->id, 'after');

        $this->mark($chat, ChatMarkType::Using, 'kept');

        $this->pruneKeeping(ChatMark::KEPT, 1);

        $pager = $this->app->make(ChatEntryPager::class);

        $this->assertSame(['message', 'message', 'kept'], $this->linesOf($pager->newest($chat)));
        $this->assertSame(
            ['message', 'message', 'kept'],
            $this->linesOf($pager->around($chat, ChatEntryPage::positionOf($gone))),
        );
    }

    #[TestWith(['agent-messages'])]
    #[TestWith(['work-message'])]
    #[TestWith(['agent-change'])]
    #[WritesRecords('a row the database itself has to refuse')]
    public function test_the_database_refuses_a_mark_without_what_its_type_shows(string $type): void
    {
        $mark = $this->mark($this->chat(), ChatMarkType::Working, 'working');

        $this->expectException(QueryException::class);

        DB::table('chat_marks')->where('id', $mark->id)->update(['type' => $type, 'subject' => null]);
    }

    /**
     * A chat of the signed-in actor.
     */
    private function chat(): InboxContract
    {
        $filters = InboxFilters::all()->withMembers()->only($this->dockChat());

        return $this->domain(InboxesApi::class)->findMany($filters)->firstOrFail();
    }

    /**
     * Writes a mark of the type in the chat.
     */
    private function mark(InboxContract $chat, ChatMarkType $type, string $subject): ChatMark
    {
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::new($type, $subject)));

        return ChatMark::query()->findOrFail($mark->id);
    }

    /**
     * What stands on the page: the subject of each mark, and a word for each message.
     *
     * @return list<string>
     */
    private function linesOf(ChatEntryPage $page): array
    {
        return $page->records
            ->map(static fn (MessageHeader|ChatMark $record): string => $record instanceof ChatMark
                ? $record->subject->get()
                : 'message')
            ->all();
    }
}

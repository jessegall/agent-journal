<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\BrowserChats;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BrowserChats::class)]
final class BrowserChatsTest extends EngineTestCase
{
    use SeedsInbox;
    use UsesTwoBrowsers;

    public function test_each_browser_of_a_user_goes_back_to_the_chat_it_opened_itself(): void
    {
        $user = $this->actor();
        $first = $this->openInbox('First', [$user])->id;
        $second = $this->openInbox('Second', [$user])->id;

        $this->inBrowser(self::FIRST)->post("/chats/{$first}/open")->assertNoContent();
        $this->travel(1)->minutes();

        $this->inBrowser(self::SECOND)->post("/chats/{$second}/open")->assertNoContent();

        $this->inBrowser(self::FIRST)->get('/last-chat')->assertRedirect("/chats/{$first}");
        $this->inBrowser(self::SECOND)->get('/last-chat')->assertRedirect("/chats/{$second}");
    }

    public function test_a_tab_opened_or_closed_in_one_browser_stays_as_it_was_in_the_other(): void
    {
        $user = $this->actor();
        $kept = $this->openInbox('Kept', [$user])->id;
        $closed = $this->openInbox('Closed', [$user])->id;

        foreach ([self::FIRST, self::SECOND] as $browser) {
            $this->inBrowser($browser)->post("/chats/{$kept}/open")->assertNoContent();
        }

        $this->inBrowser(self::FIRST)->post("/chats/{$closed}/close")->assertRedirect();

        $this->assertSame([$kept], $this->tabsIn(self::FIRST, $kept));
        $this->assertEqualsCanonicalizing([$kept, $closed], $this->tabsIn(self::SECOND, $kept));

        $this->inBrowser(self::SECOND)->post("/chats/{$closed}/open")->assertNoContent();

        $this->assertSame([$kept], $this->tabsIn(self::FIRST, $kept));
    }

    public function test_a_chat_the_user_comes_into_shows_in_every_browser_until_it_is_closed_there(): void
    {
        $user = $this->actor();
        $open = $this->openInbox('Open', [$user])->id;

        foreach ([self::FIRST, self::SECOND] as $browser) {
            $this->inBrowser($browser)->post("/chats/{$open}/open")->assertNoContent();
        }

        $this->travel(1)->minutes();

        $new = $this->openInbox('New', [$user])->id;

        $this->assertEqualsCanonicalizing([$open, $new], $this->tabsIn(self::FIRST, $open));

        $this->inBrowser(self::FIRST)->post("/chats/{$new}/close")->assertRedirect();
        $this->inBrowser(self::SECOND)->post("/chats/{$new}/open")->assertNoContent();

        $this->assertSame([$open], $this->tabsIn(self::FIRST, $open));
        $this->assertEqualsCanonicalizing([$open, $new], $this->tabsIn(self::SECOND, $open));
    }

    public function test_a_new_browser_begins_with_what_the_user_opened_last_anywhere(): void
    {
        $user = $this->actor();
        $first = $this->openInbox('First', [$user])->id;

        $this->openInbox('Second', [$user]);

        $this->travel(1)->minutes();

        $this->inBrowser(self::FIRST)->post("/chats/{$first}/open")->assertNoContent();

        $this->inBrowser(self::SECOND)->get('/last-chat')->assertRedirect("/chats/{$first}");
    }

    public function test_an_archived_chat_is_left_out_in_a_browser_that_had_it_open(): void
    {
        $user = $this->actor();
        $kept = $this->openInbox('Kept', [$user])->id;
        $inboxId = $this->openInbox('Archived', [$user])->id;

        foreach ([$kept, $inboxId] as $chatId) {
            $this->inBrowser(self::FIRST)->post("/chats/{$chatId}/open")->assertNoContent();
        }

        $this->dispatch(new ArchiveInboxCommand($inboxId));

        $this->inBrowser(self::FIRST)->get('/last-chat')->assertRedirect("/chats/{$kept}");
        $this->assertSame([$kept], $this->tabsIn(self::FIRST, $kept));
    }

    public function test_of_more_chats_than_it_shows_a_browser_begins_with_the_first_and_keeps_the_one_it_opened(): void
    {
        $user = $this->actor();
        $opened = $this->openInbox('Opened', [$user])->id;

        $this->inBrowser(self::FIRST)->post("/chats/{$opened}/open")->assertNoContent();

        $this->travel(1)->minutes();

        foreach (range(1, BrowserChats::SHOWN_LIMIT) as $number) {
            $newest = $this->openInbox("Chat {$number}", [$user])->id;
        }

        $this->assertContains($opened, $this->tabsIn(self::FIRST, $newest));

        // A browser without a session of its own would go on with what the request before it left in memory.
        $this->flushSession();

        $shown = $this->tabsIn(self::SECOND, $newest);

        $this->assertCount(BrowserChats::SHOWN_LIMIT, $shown);
        $this->assertNotContains($opened, $shown);
    }
}

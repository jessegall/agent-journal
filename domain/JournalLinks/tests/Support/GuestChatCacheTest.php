<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Commands\EndGuestLink\EndGuestLinkCommand;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestChatCache;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(GuestChatCache::class)]
final class GuestChatCacheTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsGuestChats;

    public function test_a_chat_without_a_guest_link_asks_the_database_once(): void
    {
        $this->startGuestChat();

        $guests = $this->app->make(GuestChatCache::class);
        $queries = $this->queriesOn('journal_guest_links', function () use ($guests): void {
            $this->assertFalse($guests->hasGuestLink($this->inboxId));
            $this->assertFalse($guests->hasGuestLink($this->inboxId));
        });

        $this->assertCount(1, $queries);
    }

    public function test_a_link_counts_from_the_moment_it_is_made_until_it_ends(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->startGuestChat();
        $this->current()->actAs($this->host);

        $guests = $this->app->make(GuestChatCache::class);
        $requested = new GuestRequested(60, false, hash('sha256', 'invite'), (string) Str::uuid());

        $this->assertFalse($guests->hasGuestLink($this->inboxId));

        $this->dispatch(new CreateGuestLinkCommand($this->inboxId, $requested));

        $this->assertTrue($guests->hasGuestLink($this->inboxId));

        $this->dispatch(new EndGuestLinkCommand(GuestLink::query()->sole()->id));

        $this->assertFalse($guests->hasGuestLink($this->inboxId));
    }

    public function test_a_journal_without_guest_links_has_no_cache_miss_after_the_first_read(): void
    {
        $this->startGuestChat();
        Cache::memo()->forget('guest-chats:changes');

        $guests = $this->app->make(GuestChatCache::class);
        $this->assertFalse($guests->hasGuestLink($this->inboxId));

        $this->app->forgetScopedInstances();
        $misses = [];
        Event::listen(CacheMissed::class, static function (CacheMissed $event) use (&$misses): void {
            $misses[] = $event->key;
        });

        $this->assertFalse($guests->hasGuestLink($this->inboxId));
        $this->assertSame([], $misses);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatTabReader::class)]
final class ChatTabReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_unread_messages_of_the_chats_beside_the_open_one_are_counted_without_reading_them(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $open = $this->openInbox('Open', [$viewer, $writer]);
        $beside = $this->openInbox('Beside', [$viewer, $writer]);

        $this->fillInbox($open->id, $writer, 5);
        $this->fillInbox($beside->id, $writer, 2);

        $counts = [];

        $read = $this->recordsReadFrom('messages', function () use ($viewer, $open, &$counts): void {
            $tabs = $this->app->make(ChatTabReader::class)->tabsOf($viewer, $this->chatOf($open->id));

            $counts = array_combine(
                array_map(static fn (ChatTabData $tab): string => $tab->key, $tabs),
                array_map(static fn (ChatTabData $tab): int => $tab->count, $tabs),
            );
        });

        $this->assertEquals([$open->id => 0, $beside->id => 2], $counts);
        $this->assertSame(0, $read, 'The list of who still has to read says how many wait.');
    }

    public function test_only_an_agent_in_a_container_is_followed_by_whether_it_is_online(): void
    {
        $viewer = $this->actor();
        $inContainer = $this->agentActor();
        $atTerminal = $this->terminalAgent();
        $open = $this->openInbox('Container', [$viewer, $inContainer]);

        $this->openInbox('Terminal', [$viewer, $atTerminal]);

        $reader = $this->app->make(ChatTabReader::class);
        $show = function () use ($reader, $viewer, $open, $inContainer, $atTerminal): void {
            $tabs = $reader->tabsOf($viewer, $this->chatOf($open->id));
            $events = $reader->reloadEventsOf($viewer, $tabs);

            $this->assertContains($this->onlineEventOf($inContainer->actorId()), $events);
            $this->assertNotContains($this->onlineEventOf($atTerminal->actorId), $events);
        };
        $queries = $this->queriesOn('driver_runs', $show);
        $subjects = array_filter($queries, str_starts_with(?, 'select "subject", "id" from "driver_runs"'));

        $this->assertCount(2, $subjects, implode("\n", $queries));
    }

    public function test_a_tab_without_saved_preferences_is_unpinned_and_uses_its_default_position(): void
    {
        $this->freezeTime();
        $viewer = $this->actor();
        $open = $this->openInbox('Open', [$viewer]);
        $reader = $this->app->make(ChatTabReader::class);
        [$tab] = $reader->tabsOf($viewer, $this->chatOf($open->id));

        $this->assertSame($open->id, $tab->key);
        $this->assertFalse($tab->isPinned);
        $this->assertSame((float) now()->format('U.u'), $tab->position->get());
    }

    /**
     * The broadcast that the actor came online or went offline.
     */
    private function onlineEventOf(string $actorId): string
    {
        return DataResolver::broadcastNameAt(PresenceEvent::class, RecordReference::toActor($actorId));
    }

    /**
     * The chat with its members, as its page reads it.
     */
    private function chatOf(string $inboxId): InboxContract
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        return $this->domain(InboxesApi::class)->findFirst($filters)->get();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[Tests(ChatTabReader::class)]
final class ChatTabReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_only_the_messages_of_the_chats_beside_the_open_one_are_counted(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $open = $inboxes->create(label: 'Open', members: [$viewer, $writer]);
        $beside = $inboxes->create(label: 'Beside', members: [$viewer, $writer]);

        $this->fillInbox($open->id, $writer, 5);
        $this->fillInbox($beside->id, $writer, 2);

        $counts = [];

        $read = $this->recordsReadFrom('messages', function () use ($viewer, $open, &$counts): void {
            $tabs = $this->app->make(ChatTabReader::class)->tabsOf($viewer, $open->id);

            $counts = array_combine(
                array_map(static fn (ChatTabData $tab): string => $tab->key, $tabs),
                array_map(static fn (ChatTabData $tab): int => $tab->count, $tabs),
            );
        });

        $this->assertEquals([$open->id => 0, $beside->id => 2], $counts);
        $this->assertSame(2, $read);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Http\Resolvers\ChatPinsDataResolver;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPinsDataResolver::class)]
final class ChatPinsDataResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_everyone_in_the_chat_sees_a_pin_until_one_of_them_closes_it(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $guest = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chatId, $guest->actorId(), InboxAccess::Read));

        $show = fn () => $this->actingAs($guest)
            ->get("/chats/{$chatId}")
            ->assertInertia(fn (AssertableInertia $page) => $page->count('pins', 1)->whereNot('pins.0.close', null));
        $queries = $this->queriesOn('chat_pins', $show);
        $reads = array_filter($queries, str_starts_with(?, 'select * from "chat_pins"'));

        // The list and the records it opens come from one read of the pins.
        $this->assertCount(1, $reads, implode("\n", $queries));

        $this->dispatch(new DeleteChatPinCommand($chatId, $pin->id));

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->count('pins', 0));
    }
}

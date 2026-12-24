<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use Domain\Chat\Commands\OpenChatPin\OpenChatPinCommand;
use Domain\Chat\Events\ChatPinOpened;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OpenChatPinCommand::class)]
final class OpenChatPinTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_pin_is_new_until_the_viewer_opens_it_and_again_once_it_is_pinned_again(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $writer = $this->app->make(CurrentActor::class)->actor();
        $reader = $this->readerOf($chatId);

        $this->assertPinIsNew($reader, $chatId, isNew: true);

        $this->recordEvents();
        $this->asActor($reader, fn () => $this->dispatch(new OpenChatPinCommand($chatId, $pin->id)));

        $this->assertRaised(ChatPinOpened::class);
        $this->assertPinIsNew($reader, $chatId, isNew: false);

        $this->travel(1)->minutes();
        $this->asActor($writer, fn () => $this->pin($chatId, 'https://example.com/booking', 'The page changed'));

        $this->assertPinIsNew($reader, $chatId, isNew: true);

        $this->asActor($reader, fn () => $this->dispatch(new OpenChatPinCommand($chatId, $pin->id)));

        $this->assertPinIsNew($reader, $chatId, isNew: false);
    }

    public function test_a_pin_is_never_new_for_who_pinned_it(): void
    {
        $chatId = $this->dockChat();
        $this->pin($chatId, 'https://example.com/booking');

        $this->get("/chats/{$chatId}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('pins.0.open', null),
        );
    }

    public function test_a_press_on_the_page_records_it_for_someone_who_only_reads_along(): void
    {
        $chatId = $this->dockChat();
        $this->pin($chatId, 'https://example.com/booking');
        $reader = $this->readerOf($chatId);

        $page = $this->actingAs($reader)->get("/chats/{$chatId}")->inertiaProps();

        $this->actingAs($reader)->from("/chats/{$chatId}")->post($page['pins'][0]['open']['href'])->assertRedirect();

        $this->assertPinIsNew($reader, $chatId, isNew: false);
    }

    public function test_a_pin_of_another_chat_is_refused(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');

        $this->assertThrows(
            fn () => $this->dispatch(new OpenChatPinCommand($this->dockChat(), $pin->id)),
            ChatPinRefused::class,
        );
    }

    private function readerOf(string $chatId): Actor
    {
        $reader = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chatId, $reader->actorId(), InboxAccess::Read));

        return $reader;
    }

    private function assertPinIsNew(Actor $viewer, string $chatId, bool $isNew): void
    {
        $page = $this->actingAs($viewer)->get("/chats/{$chatId}")->inertiaProps();

        $this->assertSame($isNew, $page['pins'][0]['open'] !== null);
    }
}

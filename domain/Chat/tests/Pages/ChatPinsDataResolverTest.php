<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Http\Resolvers\ChatPinsDataResolver;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatPinsDataResolver::class)]
final class ChatPinsDataResolverTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_a_chat_shows_its_pins_the_last_first_each_with_where_it_goes(): void
    {
        $chatId = $this->dockChat();
        $task = $this->taskRecord();
        $message = $this->domain(InboxesApi::class)->send($chatId, 'Start with two languages.');

        foreach (["message:{$message->id}", $task, 'https://preview.example.com/booking'] as $destination) {
            $this->pin($chatId, $destination);
            $this->travel(1)->seconds();
        }

        $taskId = RecordReference::fromText($task)->id;

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page
            ->count('pins', 3)
            ->where('pins.0.source', 'preview.example.com')
            ->where('pins.0.href', 'https://preview.example.com/booking')
            ->where('pins.0.authorName', __('chat.pin.you'))
            ->where('pins.1.href', url("/chats/{$chatId}/tasks/{$taskId}"))
            ->where('pins.2.href', url("/chats/{$chatId}?message={$message->id}")));
    }

    public function test_a_pin_of_a_record_that_is_deleted_is_not_shown(): void
    {
        $chatId = $this->dockChat();
        $task = $this->taskRecord();

        $this->pin($chatId, $task);
        $this->dispatch(new DeleteTaskCommand(RecordReference::fromText($task)->id));

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->count('pins', 0));
    }

    public function test_everyone_in_the_chat_sees_a_pin_until_one_of_them_closes_it(): void
    {
        $chatId = $this->dockChat();
        $pin = $this->pin($chatId, 'https://example.com/booking');
        $guest = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chatId, $guest->actorId(), InboxAccess::Read));

        $this->actingAs($guest)
            ->get("/chats/{$chatId}")
            ->assertInertia(fn (AssertableInertia $page) => $page->count('pins', 1)->where('pins.0.close', null));

        $this->dispatch(new DeleteChatPinCommand($chatId, $pin->id));

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->count('pins', 0));
    }
}

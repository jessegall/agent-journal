<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Records\RecordReference;
use Domain\Chat\Http\Resolvers\ChatPinsDataResolver;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Inertia\Testing\AssertableInertia;
use Tests\Chat\Support\DocksTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPinsDataResolver::class)]
final class ChatPinsDataResolverOfDomainsTest extends EngineTestCase
{
    use DocksTasks;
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
}

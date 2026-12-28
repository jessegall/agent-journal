<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenChatController::class)]
final class OpenChatControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_opening_a_chat_shows_its_closed_tab_again(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $inboxes->hide($chat->id);

        $this->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertTrue($inboxes->findMany(InboxFilters::shownTo($viewer)->only($chat->id))->isNotEmpty());
    }

    public function test_only_opening_a_chat_reads_its_messages_and_never_loading_its_page_ahead(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $chat = $this->openInbox('Talk', [$viewer, $writer]);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($chat->id, 'Hello'));

        $this->app->forgetScopedInstances();

        $this->withHeader('Purpose', 'prefetch')->get("/chats/{$chat->id}")->assertOk();

        $this->assertSame(1, $this->unreadCountOf($chat->id, $viewer));

        $this->app->forgetScopedInstances();

        $this->withoutHeader('Purpose')->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertSame(0, $this->unreadCountOf($chat->id, $viewer));
    }

    #[WritesRecords('more messages than a query may give, which take long to send one by one')]
    public function test_a_chat_with_more_unread_messages_than_a_query_may_give_opens(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $chat = $this->openInbox('Talk', [$viewer, $writer]);

        $messages = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $chat->id,
            'actor_id' => $writer->actorId(),
            'number' => $number,
            'body' => "Line {$number}",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, 501));

        $waiting = array_map(static fn (array $message): array => [
            'id' => strtolower((string) Str::ulid()),
            'message_id' => $message['id'],
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->actorId(),
            'created_at' => now(),
        ], $messages);

        DB::table('messages')->insert($messages);
        DB::table('awaited_readers')->insert($waiting);

        $this->post("/chats/{$chat->id}/open")->assertNoContent();

        $this->assertSame(0, DB::table('awaited_readers')->where('actor_id', $viewer->actorId())->count());
    }

    private function unreadCountOf(string $chatId, Actor $reader): int
    {
        $filters = MessageFilters::inInbox($chatId)->unreadBy($reader);

        return $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders())->count();
    }
}

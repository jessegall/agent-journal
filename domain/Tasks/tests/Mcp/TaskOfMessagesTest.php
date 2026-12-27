<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Domain\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Tests(CreateTaskTool::class)]
final class TaskOfMessagesTest extends EngineTestCase
{
    use SeedsInbox;

    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

    public function test_a_task_made_of_messages_and_its_messages_show_each_other(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $inboxes->send($chat->id, 'The socket drops');

        JournalServer::tool(CreateTaskTool::class, [
            'title' => self::SAMPLE_FIX_THE_SOCKET,
            'brief' => 'It drops.',
            'messages' => [$message->id, $chat->id],
        ])->assertHasNoErrors();

        $task = Task::query()->sole();
        $address = route('chats.tasks.show', ['inbox' => $chat->id, 'record' => $task->id]);
        $entry = $this->get("/chats/{$chat->id}")->inertiaProps('entries')['items'][0];

        $this->assertSame([$address], array_column($entry['records'], 'href'));

        foreach ([$address, route('tasks.show', $task->id)] as $page) {
            $this->get($page)->assertInertia(fn (AssertableInertia $shown) => $shown
                ->has('messages.lines', 1)
                ->where('messages.lines.0.text', 'The socket drops'));
        }

        $this->actingAs($this->newActor());

        $this->get(route('tasks.show', $task->id))
            ->assertInertia(fn (AssertableInertia $shown) => $shown->has('messages.lines', 0));
    }
}

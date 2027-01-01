<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(TaskShowPage::class)]
final class ChatOfTaskMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_message_the_task_comes_from_links_to_its_chat_only_while_chat_is_on(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Desk', [$this->actor()]);
        $message = $inboxes->send($chat->id, 'The socket drops.');

        $task = $this->dispatch(new CreateTaskCommand(
            CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.', messages: [$message->id]),
        ));

        $address = route('chats.messages.show', [
            'inbox' => $chat->id,
            'message' => $message->id,
        ]);

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('messages.lines.0.text', 'The socket drops.')
            ->where('messages.lines.0.href', $address));

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [ChatDomain::class]))]);

        $this->restartDomains();

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('messages.lines.0.text', 'The socket drops.')
            ->has('messages.lines.0.time')
            ->missing('messages.lines.0.href'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatActivityPage::class)]
final class ChatActivityPageTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_journal_tool_that_refused_its_call_shows_as_refused_with_its_reason(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);
        $runId = $this->startChatRun($actor, $chat->id);
        $reason = 'tasks-refused';
        $origin = new RunOrigin($runId, $actor->actorId(), InboxSubject::of($chat->id));

        $this->useTool($runId, 'mcp__journal__tasks_create', ToolType::Journal, 'Fix the socket');

        $this->app->make(Dispatcher::class)->dispatch(new ToolRefused('tasks_create', $origin, $reason));

        $this->get(route('chats.activity', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.0.refusal', $reason));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Chat\Broadcasts\ChatAgentTextShown;
use Domain\Chat\Listeners\ShowAgentText;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowAgentText::class)]
final class ShowAgentTextTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_the_viewers_get_the_text_when_a_turn_starts_and_when_it_ends(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$owner, $agent])->id;

        Event::fake([ChatAgentTextShown::class]);

        $runId = $this->startChatRun($agent, $chatId);

        Event::assertDispatched(
            ChatAgentTextShown::class,
            static fn (ChatAgentTextShown $shown): bool => $shown->viewerIds === [$owner->actorId()]
                && $shown->subject === InboxSubject::of($chatId),
        );

        Event::fake([ChatAgentTextShown::class]);

        $this->dispatch(new EndDriverRunCommand($runId));

        Event::assertDispatched(ChatAgentTextShown::class);
    }

    public function test_a_tool_that_changes_nothing_on_the_screen_sends_no_text(): void
    {
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $runId = $this->startChatRun($agent, $chatId);

        Event::fake([ChatAgentTextShown::class]);

        $this->app->make(ShowAgentText::class)->handle(new HookCalled(
            $runId,
            $agent->actorId(),
            InboxSubject::of($chatId),
            HookType::ToolRequested->value,
            'hook-1',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
        ));

        Event::assertNotDispatched(ChatAgentTextShown::class);
    }

    public function test_a_chat_of_agents_alone_sends_no_text(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Work', [$agent, $this->agentActor()])->id;

        Event::fake([ChatAgentTextShown::class]);

        $this->startChatRun($agent, $chatId);

        Event::assertNotDispatched(ChatAgentTextShown::class);
    }
}

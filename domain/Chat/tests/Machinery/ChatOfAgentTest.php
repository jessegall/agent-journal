<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Http\Controllers\Terminal\TerminalPageController;
use Domain\Chat\Support\ChatOfAgent;
use Domain\Chat\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * An agent's terminal page leads back to the viewer's chat with that agent, on the agent's chat page.
 */
#[TestsMachinery(ChatOfAgent::class)]
final class ChatOfAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_terminal_page_leads_back_to_the_agents_chat_page(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'main-agent');
        $agent = $this->journal->agentCalled('Agent 2')->id;

        $this->actingAs($this->journal->ownerUser())->get(route('web.terminal', ['agent' => $agent]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TerminalPageController::PAGE)
                ->where('chatUrl', route('chat.agent-chat', ['agent' => $agent], false))
                ->etc(),
        );
    }
}

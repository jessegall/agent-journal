<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Http\Controllers\Terminal\TerminalPageController;
use Domain\Chat\Support\ChatOfAgent;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * An agent's terminal page leads back to the viewer's chat with that agent, addressed by its inbox, and to none while
 * they have no chat.
 */
#[TestsMachinery(ChatOfAgent::class)]
final class ChatOfAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_terminal_page_leads_back_to_the_agents_chat_by_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2')->id;

        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');

        $this->actingAs($this->journal->ownerUser())->get(route('web.terminal', ['agent' => $agent]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TerminalPageController::PAGE)
                ->where('conversationUrl', route('chat.conversation', ['conversation' => $inbox->id], false))
                ->etc(),
        );
    }

    public function test_with_no_chat_yet_the_terminal_page_leads_to_none(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2')->id;

        $this->actingAs($this->journal->ownerUser())->get(route('web.terminal', ['agent' => $agent]))->assertInertia(
            fn (AssertableInertia $page) => $page->component(TerminalPageController::PAGE)
                ->where('conversationUrl', null)
                ->etc(),
        );
    }
}

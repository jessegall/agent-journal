<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Http\Pages\ListPage\Data\PageActionData;
use Domain\Chat\Support\ChatOfAgent;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * The owner opens their chat with an agent from the Agents page, or that chat with the agent's terminal or recent
 * activity beside it; an agent the owner has no chat with offers no way in.
 */
#[TestsMachinery(ChatOfAgent::class)]
final class ChatOfAgentTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = [];

    public function test_the_chat_opens_on_its_page_or_with_the_agents_terminal_or_activity_beside_it(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $this->actingAs($this->journal->ownerUser());

        $opening = $this->app->make(ChatOfAgent::class)->openingOf($agent->id);

        $chatAddress = route('chat.conversation', ['conversation' => $inbox->id], false);
        $terminalValues = ['conversation' => $inbox->id, 'agent' => $agent->id, 'beside' => 'terminal'];
        $activityValues = ['conversation' => $inbox->id, 'agent' => $agent->id, 'beside' => 'activity'];
        $terminalAddress = route('chat.agent-panel', $terminalValues, false);
        $activityAddress = route('chat.agent-panel', $activityValues, false);
        $optionAddresses = array_map($this->addressOf(...), $opening->options ?? []);
        $this->assertSame($chatAddress, $opening?->href);
        $this->assertSame([$terminalAddress, $activityAddress], $optionAddresses);
    }

    public function test_an_agent_without_a_chat_offers_no_way_in(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $this->actingAs($this->journal->ownerUser());

        $agent = $this->journal->agentCalled('Agent 2');

        $opening = $this->app->make(ChatOfAgent::class)->openingOf($agent->id);

        $this->assertNull($opening);
    }

    private function addressOf(PageActionData $option): string|null
    {
        return $option->href;
    }
}

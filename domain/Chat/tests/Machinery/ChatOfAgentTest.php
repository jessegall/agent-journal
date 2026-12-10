<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use Domain\Chat\Http\Support\ChatOfAgent;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * The owner opens their chat with an agent from the Agents page, or that chat with the agent's terminal or recent
 * activity beside it; an agent the owner has no chat with offers no way in.
 */
#[TestsMachinery(ChatOfAgent::class)]
final class ChatOfAgentTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_the_chat_opens_on_its_page_and_the_agents_terminal_or_activity_in_a_sheet_on_its_page(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $this->actingAs($this->journal->ownerUser());

        [$opening] = $this->app->make(ChatOfAgent::class)->actionsFor($agent->id);

        $chatAddress = route('chat.show', ['chat' => $inbox->id], false);
        $sheetValues = ['agent' => $agent->id];
        $terminalAddress = route('agents.terminal', $sheetValues, false);
        $activityAddress = route('agents.activity', $sheetValues, false);
        $optionAddresses = array_map($this->addressOf(...), $opening->options ?? []);
        $this->assertSame($chatAddress, $opening->href);
        $this->assertSame([$terminalAddress, $activityAddress], $optionAddresses);
    }

    public function test_an_agent_without_a_chat_offers_no_way_in(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $this->actingAs($this->journal->ownerUser());

        $agent = $this->journal->agentCalled('Agent 2');

        $actions = $this->app->make(ChatOfAgent::class)->actionsFor($agent->id);

        $this->assertSame([], $actions);
    }

    private function addressOf(PageActionData $option): string|null
    {
        return $option->href;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}

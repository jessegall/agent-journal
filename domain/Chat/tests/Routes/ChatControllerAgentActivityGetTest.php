<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens a chat with one of its agents' activity next to it: a child page of the chat at its own address.
 */
#[TestsRoute('GET', 'chat.agent-activity')]
final class ChatControllerAgentActivityGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_names_the_agent_and_its_activity_panel(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $values = ['chat' => $inbox->id, 'agent' => $agent->id];

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-activity', $values))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('conversation.selectedInboxId', $inbox->id)
                ->where('panel.key', 'activity')
                ->where('panel.agentId', $agent->id)
                ->where('panel.component.path', 'components/toolLog/AgentActivityView')
                ->where('activity.agentName', 'Agent 2')
                ->has('activity.items', 0)
                ->where('target.id', $agent->id)
                ->etc());
    }

    public function test_an_opened_tool_call_is_read_only_by_the_reload_that_opens_it(): void
    {
        $this->journal->mcpTool($this->journal->owner()->installProfiles()->signedStart('Agent 2'), 'projects_list', []);
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $values = ['chat' => $inbox->id, 'agent' => $agent->id];
        $callId = $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-activity', $values))
            ->inertiaProps('activity.items.0.id');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-activity', [...$values, 'call' => $callId]))
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('toolCall')
                ->reloadOnly('toolCall', fn (AssertableInertia $reload) => $reload->where('toolCall.arguments', '{}')
                    ->missing('chat')
                    ->etc()));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $inbox = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')->pairChatOf('Owner', 'Agent 2');
        $values = ['chat' => $inbox->id, 'agent' => $journal->agentCalled('Agent 2')->id];

        return RouteCall::as(Caller::User)->parameters($values);
    }
}

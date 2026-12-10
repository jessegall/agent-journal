<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Deprecated\Processes\Dtos\SegmentKey;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * The owner opens a chat with one of its agents' terminal next to it: a child page of the chat at its own address.
 */
#[TestsRoute('GET', 'chat.agent-terminal')]
final class ChatControllerAgentTerminalGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_names_the_agent_and_its_terminal_panel(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');
        $agent = $this->journal->agentCalled('Agent 2');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Agent 2')
            ->pairChatOf('Owner', 'Agent 2');
        $values = ['chat' => $inbox->id, 'agent' => $agent->id];

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-terminal', $values))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(ChatPage::COMPONENT)
                ->where('conversation.selectedInboxId', $inbox->id)
                ->where('panel.key', 'terminal')
                ->where('panel.agentId', $agent->id)
                ->where('panel.component.path', 'components/terminal/AgentTerminalView')
                ->where('terminal.agentName', 'Agent 2')
                ->has('terminal.commands', 0)
                ->where('target.id', $agent->id)
                ->etc());
    }

    public function test_two_visible_runs_receive_independent_output_props(): void
    {
        $this->journal->owner()->installProfiles()->agent('Builder', 'agent');
        $agent = $this->journal->agentCalled('Builder');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Builder')
            ->pairChatOf('Owner', 'Builder');
        $this->journal->actAs('Builder')
            ->processRun('First', 'make')
            ->runningSegment('First', new SegmentKey(1, 1, 'make'))
            ->processRun('Second', 'make')
            ->runningSegment('Second', new SegmentKey(1, 1, 'make'));
        $first = $this->journal->processRunCalled('First');
        $second = $this->journal->processRunCalled('Second');
        $host = ['chat' => $inbox->id, 'agent' => $agent->id];

        $response = $this->actingAs($this->journal->ownerUser())->get(route('chat.agent-terminal', [
            ...$host,
            'slots' => [
                ['slot' => 'first', 'runId' => $first->id],
                ['slot' => 'second', 'runId' => $second->id],
            ],
        ]));
        $response->assertInertia(fn (AssertableInertia $page) => $page->has('chatScrollScopes.terminals', 2)->etc());

        $one = $response->inertiaProps('chatScrollScopes.terminals.0');
        $two = $response->inertiaProps('chatScrollScopes.terminals.1');
        $this->assertNotSame($one['position'], $two['position']);

        $read = route('chat.agent-terminal', [...$host, 'occurrence' => $one['token']]);
        $this->actingAs($this->journal->ownerUser())->get($read)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly($one['output'], fn (AssertableInertia $output) => $output
                ->where($one['output'].'.status', 'ready')
                ->missing($two['output'])
                ->etc())
            ->reload(fn (AssertableInertia $output) => $output
                ->missing($two['output'])
                ->etc(), only: $two['output'])
            ->reloadOnly($one['status'], fn (AssertableInertia $status) => $status
                ->where($one['status'].'.status', 'ready')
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

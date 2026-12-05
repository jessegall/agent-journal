<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Http\Pages\Agents\AgentGeneralPage;
use App\Http\Pages\Agents\AgentSessionsPage;
use App\Http\Pages\ChildPages\ChildPageVisit;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Inertia\Support\Header;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A visit the browser sends partial with the child page placeholder reads only the properties the child page and its
 * child layouts declare, less the lazy ones the shown page has loaded, such as the agent's target, beside any it names
 * itself, when the address shown is of the same record; a visit from another record or the list alone is sent whole.
 */
#[TestsMachinery(ChildPageVisit::class)]
final class ChildPageVisitTest extends TestCase
{
    private const string SESSIONS = '/agents/01JAGENTS00000000000000001/sessions';

    private const string SAME_AGENT = '/agents/01JAGENTS00000000000000001/subagents';

    private const string OTHER_AGENT = '/agents/01JAGENTS00000000000000002/subagents';

    private const string AGENT = '/agents/01JAGENTS00000000000000001';

    private const string CHAT = '/chats/01JCHATS00000000000000001';

    public function test_from_another_page_of_the_same_record_the_placeholder_becomes_the_child_page_properties_less_those_loaded(): void
    {
        $request = $this->visitFrom(self::SAME_AGENT, ChildPageVisit::PROPERTIES_PLACEHOLDER);

        $this->childPageVisit()->restrictTo($request, AgentSessionsPage::ROUTE);

        $this->assertEqualsCanonicalizing(['sessionItems', 'sheet', 'tab', 'tabComponent'], $this->requested($request));
    }

    public function test_the_props_a_visit_names_are_kept_beside_the_child_page_properties(): void
    {
        $request = $this->visitFrom(self::SAME_AGENT, 'layout,'.ChildPageVisit::PROPERTIES_PLACEHOLDER);

        $this->childPageVisit()->restrictTo($request, AgentSessionsPage::ROUTE);

        $expected = ['layout', 'sessionItems', 'sheet', 'tab', 'tabComponent'];
        $this->assertEqualsCanonicalizing($expected, $this->requested($request));
    }

    public function test_from_another_record_or_the_list_alone_the_page_is_sent_whole(): void
    {
        $fromOtherAgent = $this->visitFrom(self::OTHER_AGENT, ChildPageVisit::PROPERTIES_PLACEHOLDER);
        $fromList = $this->visitFrom('/agents', ChildPageVisit::PROPERTIES_PLACEHOLDER);

        $this->childPageVisit()->restrictTo($fromOtherAgent, AgentSessionsPage::ROUTE);
        $this->childPageVisit()->restrictTo($fromList, AgentSessionsPage::ROUTE);

        $this->assertFalse($fromOtherAgent->headers->has(Header::PARTIAL_ONLY));
        $this->assertFalse($fromList->headers->has(Header::PARTIAL_ONLY));
    }

    public function test_a_visit_without_the_placeholder_is_left_as_it_came(): void
    {
        $request = $this->visitFrom(self::SAME_AGENT, 'layout');

        $this->childPageVisit()->restrictTo($request, AgentSessionsPage::ROUTE);

        $this->assertSame(['layout'], $this->requested($request));
    }

    public function test_a_visit_to_an_unrelated_page_drops_the_placeholder(): void
    {
        $alone = $this->visitFrom(self::SAME_AGENT, ChildPageVisit::PROPERTIES_PLACEHOLDER, '/agents');
        $withNamedProps = $this->visitFrom(self::SAME_AGENT, 'layout,'.ChildPageVisit::PROPERTIES_PLACEHOLDER, '/agents');

        $this->childPageVisit()->restrictTo($alone, 'agents.list');
        $this->childPageVisit()->restrictTo($withNamedProps, 'agents.list');

        $this->assertFalse($alone->headers->has(Header::PARTIAL_ONLY));
        $this->assertSame(['layout'], $this->requested($withNamedProps));
    }

    public function test_closing_an_agent_sheet_keeps_the_loaded_header_and_facts(): void
    {
        $terminal = self::AGENT.'/terminal';
        $request = $this->visitFrom($terminal, ChildPageVisit::PROPERTIES_PLACEHOLDER, self::AGENT);

        $this->childPageVisit()->restrictTo($request, AgentGeneralPage::ROUTE);

        $this->assertEqualsCanonicalizing(['sheet', 'tab', 'tabComponent'], $this->requested($request));
    }

    public function test_closing_a_chat_panel_requests_the_parent_props(): void
    {
        $terminal = self::CHAT.'/agents/01JAGENTS00000000000000001/terminal';
        $request = $this->visitFrom($terminal, ChildPageVisit::PROPERTIES_PLACEHOLDER, self::CHAT);

        $this->childPageVisit()->restrictTo($request, ChatPage::ROUTE);

        $this->assertEqualsCanonicalizing(['chat', 'panel', 'subagents'], $this->requested($request));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    private function childPageVisit(): ChildPageVisit
    {
        return $this->app->make(ChildPageVisit::class);
    }

    private function visitFrom(string $shownAddress, string $props, string $destination = self::SESSIONS): Request
    {
        $placeholder = ChildPageVisit::PROPERTIES_PLACEHOLDER.':'.$shownAddress;
        $requested = str_replace(ChildPageVisit::PROPERTIES_PLACEHOLDER, $placeholder, $props);
        $request = Request::create($destination);
        $request->headers->set(Header::PARTIAL_ONLY, $requested);
        $route = $this->app->make(Router::class)->getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    /**
     * @return list<string>
     */
    private function requested(Request $request): array
    {
        return explode(',', (string) $request->headers->get(Header::PARTIAL_ONLY));
    }
}

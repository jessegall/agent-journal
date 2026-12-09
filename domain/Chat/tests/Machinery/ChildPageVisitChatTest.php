<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Http\ChildPages\ChildPageVisit;
use App\Http\Pages\Agents\AgentGeneralPage;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Inertia\Support\Header;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * Closing a chat's panel or an agent's sheet, such as its terminal, visits the page below and reads only what it lacks.
 */
#[TestsMachinery(ChildPageVisit::class)]
final class ChildPageVisitChatTest extends TestCase
{
    private const string CHAT = '/chats/01JCHATS00000000000000001';

    private const string AGENT = '/agents/01JAGENTS00000000000000001';

    public function test_closing_a_chat_panel_requests_the_parent_props(): void
    {
        $terminal = self::CHAT.'/agents/01JAGENTS00000000000000001/terminal';
        $request = $this->visitFrom($terminal);

        $this->app->make(ChildPageVisit::class)->restrictTo($request, ChatPage::ROUTE);

        $requested = explode(',', (string) $request->headers->get(Header::PARTIAL_ONLY));
        $this->assertEqualsCanonicalizing(['chat', 'latestChatMessageId', 'panel', 'subagents', 'thinking'], $requested);
    }

    public function test_closing_an_agent_sheet_keeps_the_loaded_header_and_facts(): void
    {
        $request = $this->visitFrom(self::AGENT.'/terminal', self::AGENT);

        $this->app->make(ChildPageVisit::class)->restrictTo($request, AgentGeneralPage::ROUTE);

        $requested = explode(',', (string) $request->headers->get(Header::PARTIAL_ONLY));
        $this->assertEqualsCanonicalizing(['sheet', 'tab', 'tabComponent'], $requested);
    }

    private function visitFrom(string $shownAddress, string $destination = self::CHAT): Request
    {
        $request = Request::create($destination);
        $request->headers->set(Header::PARTIAL_ONLY, ChildPageVisit::PROPERTIES_PLACEHOLDER.':'.$shownAddress);
        $route = $this->app->make(Router::class)->getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}

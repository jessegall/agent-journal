<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Layouts\Agents\AgentsPageLayout;
use Domain\Chat\ChatDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens an agent's Chats tab, which the Chat domain adds to every agent's page, at its own address.
 */
#[TestsRoute('GET', 'agents.chats')]
final class AgentChatsControllerChatsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_tab_sends_its_list_and_is_one_of_the_agent_s_tabs(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Writer');
        $writer = $this->journal->agentCalled('Writer');

        $address = route('agents.chats', ['agent' => $writer->id]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('target.id', $writer->id)
                ->where('tab', 'chats')
                ->where('list.key', 'chats')
                ->where('tabComponent.path', 'pages/agents/partials/AgentRecordTab')
                ->where('target.tabs', fn ($tabs): bool => in_array('chats', array_column($tabs->all(), 'key'), true))
                ->missing('facts')
                ->reloadOnly('records', fn (AssertableInertia $records) => $records
                    ->where('records.search', '')
                    ->where('records.page', 1)
                    ->etc())
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->idleAgent('Writer')->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $journal->agentCalled('Writer')->id])
            ->hiddenFrom('Member');
    }
}

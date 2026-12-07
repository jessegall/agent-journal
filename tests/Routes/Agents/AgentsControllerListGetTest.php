<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Enums\AgentListFilter;
use App\Http\Layouts\Agents\AgentsPageLayout;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Agents page: the agents that are not deleted and not subagents, active ones by default.
 */
#[TestsRoute('GET', 'agents.list')]
final class AgentsControllerListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_leaves_out_subagents_deleted_and_by_default_stopped_agents(): void
    {
        $this->seedAgents();

        $this->actingAs($this->journal->ownerUser())->get(route('agents.list'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(AgentsPageLayout::COMPONENT)
                ->where('layout.items', $this->labelsAre(['Writer']))
                ->missing('layout.slotComponent')
                ->missing('target'),
        );
    }

    public function test_all_adds_the_stopped_agents_and_a_search_narrows_by_name(): void
    {
        $this->seedAgents();
        $all = AgentListFilter::All->value;

        $everyAgent = route('agents.list', ['filter' => $all]);
        $searched = route('agents.list', ['filter' => $all, 'q' => 'Retir']);

        $this->actingAs($this->journal->ownerUser())->get($everyAgent)->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.items', $this->labelsAre(['Retired', 'Writer'])),
        );
        $this->get($searched)->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.items', $this->labelsAre(['Retired'])),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }

    /**
     * @param  list<string>  $labels
     * @return callable(Collection<int, array<string, mixed>>): bool
     */
    private function labelsAre(array $labels): callable
    {
        return fn (Collection $records) => $records->pluck('label')->sort()->values()->all() === $labels;
    }

    private function seedAgents(): void
    {
        $this->journal->owner()
            ->installInboxes()
            ->agent('Writer')
            ->subagent('Writer', 'Reader')
            ->idleAgent('Retired')
            ->idleAgent('Deleted');
        $this->journal->asOwner(new RetireAgentCommand($this->journal->agentCalled('Retired')->id));
        $this->journal->asOwner(new DeleteAgentCommand($this->journal->agentCalled('Deleted')->id));
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}

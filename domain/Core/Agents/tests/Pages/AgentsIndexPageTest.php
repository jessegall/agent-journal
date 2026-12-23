<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Http\Filters\AgentListFilter;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AgentsIndexPage::class)]
final class AgentsIndexPageTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_agents_show_newest_number_first(): void
    {
        $actor = $this->actor();
        $agents = $this->domain(AgentsApi::class);

        $first = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $newest = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace'),
            ),
        );

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Agents')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.href', route('agents.show', $newest->id)));
    }

    public function test_no_agents_shows_the_empty_list(): void
    {
        $this->actor();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page->where('results.isBlank', true));
    }

    public function test_the_landing_offers_quick_actions_and_lists_no_accounts(): void
    {
        $this->actor();

        $this->accountId();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('frame.actions.primary')
            ->where('landing.ways.0.action', AddAccountDialogData::addAction()->toArray())
            ->has('landing.sections', 0));
    }

    public function test_a_native_subagent_is_listed_where_the_agent_that_started_it_works(): void
    {
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude', None::create()));

        $placed = [];

        foreach (AgentListFilter::cases() as $filter) {
            $shown = Agent::query()->tap(fn (Builder $agents) => $filter->filter($agents))->pluck('id');

            if ($shown->contains($host->id)) {
                $placed[] = $shown->contains($child->id);
            }
        }

        $this->assertNotContains(false, $placed);
    }
}

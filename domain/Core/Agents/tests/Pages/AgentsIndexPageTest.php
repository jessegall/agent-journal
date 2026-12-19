<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AgentsIndexPage::class)]
final class AgentsIndexPageTest extends EngineTestCase
{
    public function test_the_agents_show_newest_number_first(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $agents = $this->domain(AgentsApi::class);
        $first = $actors->findOrFail($actors->create()->id);
        $second = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $first->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $newest = $this->dispatch(
            new CreateAgentCommand(
                $second->actorId(),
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
}

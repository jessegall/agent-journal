<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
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

        $agents->create($first, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $newest = $agents->create($second, $this->accountId(), CreateAgentData::from([
            'name' => 'Grace',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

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

    public function test_the_landing_counts_the_agents_and_opens_each_account_they_run_on(): void
    {
        $this->actor();

        $accountId = $this->accountId();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('frame.actions.primary')
            ->missing('addAccount')
            ->where('landing.sections.0.title', __('agents.landing.accounts'))
            ->where('landing.sections.0.lines.0.action.href', route('accounts.show', $accountId)));
    }
}

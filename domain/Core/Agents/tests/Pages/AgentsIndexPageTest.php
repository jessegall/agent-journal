<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Inertia\Testing\AssertableInertia;

#[Tests(AgentsIndexPage::class)]
final class AgentsIndexPageTest extends EngineTestCase
{
    public function test_the_agents_show_newest_number_first(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $agents = $this->domain(AgentsStore::class);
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
            ->component('agents/Index')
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

    public function test_the_header_adds_an_account_of_either_provider(): void
    {
        $this->actor();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.dialog', 'accounts.add')
            ->where('addAccount.dialog', 'accounts.add')
            ->where('addAccount.providers.0.value', ClaudeAccountProvider::KEY)
            ->where('addAccount.providers.1.mark.label', new CodexAccountProvider()->label())
            ->where('addAccount.url', route('setup.accounts.store'))
            ->where('addAccount.loginUrl', route('accounts.logins.store'))
            ->where('addAccount.providers.0.signIns.0.isLogin', true)
            ->where('accountLogins', []));
    }
}

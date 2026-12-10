<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Http\Pages\AgentsIndexPage;
use Inertia\Testing\AssertableInertia;

#[Tests(AgentsIndexPage::class)]
final class AgentsIndexPageTest extends EngineTestCase
{
    public function test_the_agents_show_newest_number_first(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsDomain::class);
        $agents = $this->domain(AgentsDomain::class);
        $first = $actors->findOrFail($actors->create($actor)->id);
        $second = $actors->findOrFail($actors->create($actor)->id);
        $agents->create($actor, $first, new CreateAgentData('Ada'));
        $newest = $agents->create($actor, $second, new CreateAgentData('Grace'));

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
}

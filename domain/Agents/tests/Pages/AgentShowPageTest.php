<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Http\Pages\AgentShowPage;
use Inertia\Testing\AssertableInertia;

#[Tests(AgentShowPage::class)]
final class AgentShowPageTest extends EngineTestCase
{
    public function test_the_agent_shows_beside_the_list(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsDomain::class);
        $participant = $actors->findOrFail($actors->create($actor)->id);
        $agent = $this->domain(AgentsDomain::class)->create($actor, $participant, new CreateAgentData('Ada'));

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('agents/Index')
            ->where('selectedKey', $agent->id)
            ->where('target.name', 'Ada')
            ->where('target.number', $agent->number));
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/agents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}

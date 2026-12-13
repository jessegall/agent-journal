<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Http\AgentFormFactory;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Inertia\Testing\AssertableInertia;

#[Tests(AgentShowPage::class)]
final class AgentShowPageTest extends EngineTestCase
{
    public function test_the_agent_shows_beside_the_list(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->domain(AgentsApi::class)->create($participant, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $this->get("/agents/{$agent->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $agent->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Agent {$agent->number}")
            ->where('reader.title', 'Ada')
            ->where('reader.menu.groups.0.items.0.label', AgentFormFactory::RENAME)
            ->where('reader.menu.groups.3.items.0.label', 'Delete')
            ->whereNot('reader.menu.groups.3.items.0.action.page.confirm', null));
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/agents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}

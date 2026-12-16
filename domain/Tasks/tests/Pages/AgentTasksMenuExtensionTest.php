<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Http\Menus\AgentTasksMenuExtension;

#[Tests(AgentTasksMenuExtension::class)]
final class AgentTasksMenuExtensionTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_offers_to_show_the_tasks_of_its_actor(): void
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

        $request = MenuRequest::from(['key' => RecordMenu::KEY, 'subject' => "agent:{$agent->id}", 'actor' => $actor]);
        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
        $tasks = array_find($groups, static fn (array $group): bool => $group['key'] === 'tasks');

        $this->assertSame(route('tasks.actor', $participant->getKey()), $tasks['items'][0]['action']['page']['href']);
    }
}

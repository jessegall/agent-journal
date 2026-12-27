<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Http\Menus\AgentTasksMenuExtension;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentTasksMenuExtension::class)]
final class AgentTasksMenuExtensionTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_offers_to_show_the_tasks_of_its_actor(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $request = new MenuRequest(RecordMenu::KEY, "agent:{$agent->id}", $actor);
        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
        $tasks = array_find($groups, static fn (array $group): bool => $group['key'] === 'tasks');

        $this->assertSame(route('tasks.actor', $agent->actorId()), $tasks['items'][0]['action']['page']['href']);
    }
}

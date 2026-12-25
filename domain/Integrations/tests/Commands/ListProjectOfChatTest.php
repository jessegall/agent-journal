<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ListProjectOfChat\ListProjectOfChatCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ListProjectOfChatCommand::class)]
final class ListProjectOfChatTest extends EngineTestCase
{
    public function test_the_same_project_twice_stands_once_on_the_list(): void
    {
        $user = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Work', members: [$user]);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Site')));
        $address = new Some('https://github.com/acme/site');

        foreach ([1, 2] as $time) {
            $this->dispatch(new ListProjectOfChatCommand($chat->id, $project->id, $user->actorId(), $address));
        }

        $this->assertDatabaseCount('chat_projects', 1);
        $this->assertDatabaseCount('chat_repositories', 1);
    }
}

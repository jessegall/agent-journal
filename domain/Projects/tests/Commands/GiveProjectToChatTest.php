<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\GiveProjectToChat\GiveProjectToChatCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectGivenToChat;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(GiveProjectToChatCommand::class)]
final class GiveProjectToChatTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_gives_a_chat_a_project_and_an_agent_gives_it_nothing(): void
    {
        $user = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Garden planner')));
        $command = new GiveProjectToChatCommand($project->id, 'the chat');

        $this->recordEvents();

        $this->asActor($this->agentActor(), fn () => $this->dispatch($command));

        $this->assertNotRaised(ProjectGivenToChat::class);

        $this->dispatch($command);

        $this->assertRaised(
            ProjectGivenToChat::class,
            static fn (ProjectGivenToChat $given): bool => $given->inboxId === 'the chat'
                && $given->userId === $user->actorId()
                && $given->repository->isEmpty(),
        );
    }
}

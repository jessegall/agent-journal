<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\OpenProjectChatController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenProjectChatController::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class OpenProjectChatControllerTest extends EngineTestCase
{
    public function test_it_opens_a_new_chat_about_the_project_named_and_not_the_newest(): void
    {
        $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Garden planner')));
        $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Shed planner')));

        $this->get(route('projects.new_chat', $project->id))
            ->assertRedirect(route('chats.new', ['project' => $project->id]));
    }
}

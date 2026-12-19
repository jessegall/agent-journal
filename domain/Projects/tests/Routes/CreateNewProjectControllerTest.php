<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Http\Controllers\CreateNewProjectController;
use Domain\Projects\Http\Requests\CreateNewProjectRequest;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;

#[Tests(CreateNewProjectController::class)]
final class CreateNewProjectControllerTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_name_becomes_a_project_with_its_own_repository_and_the_step_goes_on(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $next = route('projects.add.connected', ['project' => CreateNewProjectRequest::MADE_RECORD], absolute: false);

        $response = $this->post(route('projects.new.store'), [
            'name' => 'Garden planner',
            'next' => $next,
        ]);

        $project = Project::query()->newestNumberFirst()->option()->get();

        $response->assertRedirect(route('projects.add.connected', $project->id));

        $this->assertSame('Garden planner', $project->name);
        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }

    public function test_a_blank_name_is_refused_and_no_project_is_made(): void
    {
        $this->actor();

        $this->withExceptionHandling()
            ->from(route('projects.add.new'))
            ->post(route('projects.new.store'), [
                'name' => '',
                'next' => route(
                    'projects.add.connected',
                    ['project' => CreateNewProjectRequest::MADE_RECORD],
                    absolute: false,
                ),
            ])
            ->assertRedirect(route('projects.add.new'))
            ->assertSessionHasErrors('name');

        $this->assertFalse(Project::query()->exists());
    }
}

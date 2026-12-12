<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\DeleteProjectController;
use Domain\Projects\Models\Project;

#[Tests(DeleteProjectController::class)]
final class DeleteProjectControllerTest extends EngineTestCase
{
    public function test_a_delete_removes_the_project_and_goes_to_the_list(): void
    {
        $this->actor();
        $this->post('/projects', ['name' => 'x', 'folder' => 'x']);
        $project = Project::query()->firstOrFail();

        $this->delete("/projects/{$project->id}")->assertRedirect('/projects');

        $this->assertDatabaseCount('projects', 0);
    }
}

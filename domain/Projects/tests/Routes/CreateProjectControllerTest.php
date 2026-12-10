<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\CreateProjectController;
use Domain\Projects\Models\Project;

#[Tests(CreateProjectController::class)]
final class CreateProjectControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_project_and_goes_back(): void
    {
        $this->actor();

        $response = $this->from('/projects')->post('/projects', ['name' => 'x', 'folder' => 'x']);

        $created = Project::query()->firstOrFail()->asResource();
        $response->assertRedirect('/projects')->assertInertiaFlash('notice', $created->createdNotice());

        $this->assertDatabaseHas('projects', ['name' => 'x', 'folder' => 'x']);
    }

    public function test_a_bad_post_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from('/projects')->post('/projects', [])->assertRedirect('/projects')->assertSessionHasErrors('name');

        $this->assertDatabaseCount('projects', 0);
    }
}

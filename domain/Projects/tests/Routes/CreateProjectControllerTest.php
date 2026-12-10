<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\CreateProjectController;

#[Tests(CreateProjectController::class)]
final class CreateProjectControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_project_and_goes_back(): void
    {
        $this->actor();

        $this->from('/projects')->post('/projects', ['name' => 'x', 'folder' => 'x'])->assertRedirect('/projects');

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

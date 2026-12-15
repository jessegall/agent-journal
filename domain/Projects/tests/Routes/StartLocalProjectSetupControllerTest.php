<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Models\Project;

#[Tests(StartLocalProjectSetupController::class)]
final class StartLocalProjectSetupControllerTest extends EngineTestCase
{
    public function test_the_folder_card_makes_a_project_waiting_on_its_link_and_shows_its_command(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/projects/add/local'])->assertRedirect('/projects/add/local');

        $project = Project::query()->newestNumberFirst()->firstOrFail();

        $this->assertTrue($project->linkCommandLine()->isDefined());
    }
}

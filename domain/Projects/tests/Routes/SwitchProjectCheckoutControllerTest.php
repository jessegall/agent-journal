<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Http\Controllers\SwitchProjectCheckoutController;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(SwitchProjectCheckoutController::class)]
final class SwitchProjectCheckoutControllerTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_agent_s_project_folder_switches_to_a_separate_copy_as_that_agent(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->newActor();
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $folder = $this->asActor(
            $agent,
            fn (): mixed => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)),
        );

        $response = $this->from("/projects/{$project->id}")->post("/projects/checkouts/{$folder->id}/switch");

        $copy = Project::query()->findOrFail($project->id)->getActiveCheckoutsOf($agent->actorId())->sole();

        $response->assertRedirect("/projects/{$project->id}")->assertInertiaFlash(
            'notice',
            __('projects.checkout_menu.switched'),
        );

        $this->assertSame(FolderMode::SeparateCopy, $copy->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $copy->status);
    }
}

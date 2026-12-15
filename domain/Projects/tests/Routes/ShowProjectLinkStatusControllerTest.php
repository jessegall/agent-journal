<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Http\Controllers\ShowProjectLinkStatusController;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(ShowProjectLinkStatusController::class)]
final class ShowProjectLinkStatusControllerTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_script_waits_until_the_folder_is_confirmed_and_then_gets_its_key(): void
    {
        config(['journal.projects.host_folder' => '/Users/someone/agent-journal/projects']);

        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->get(route('projects.link-status', $code))->assertOk()->assertSeeText('status=waiting');

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $key = $this->linkOf($project)->key()->get();

        $response = $this->get(route('projects.link-status', $code))->assertOk();

        $response->assertSeeText('status=confirmed')->assertSeeText("key={$key}")->assertDontSeeText('copy=');
    }

    public function test_a_cancelled_folder_is_not_found(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);
        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Cancel])));
        $this->withExceptionHandling();

        $this->get(route('projects.link-status', $code))->assertNotFound();
    }
}

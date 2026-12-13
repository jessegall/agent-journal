<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CancelProjectLink\CancelProjectLinkCommand;
use Domain\Projects\Commands\ConfirmProjectLink\ConfirmProjectLinkCommand;
use Domain\Projects\Http\Controllers\ShowProjectLinkStatusController;
use Domain\Projects\Tests\Support\SeedsLinks;

#[Tests(ShowProjectLinkStatusController::class)]
final class ShowProjectLinkStatusControllerTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_script_waits_until_the_folder_is_confirmed_and_then_gets_its_key_and_copy(): void
    {
        config(['journal.projects.host_folder' => '/Users/someone/agent-journal/projects']);

        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);

        $this->get(route('projects.link-status', $code))->assertOk()->assertSeeText('status=waiting');

        $this->dispatch(new ConfirmProjectLinkCommand($project->id));

        $key = $this->linkOf($project)->key()->get();
        $copy = "/Users/someone/agent-journal/projects/project-{$project->number}";

        $response = $this->get(route('projects.link-status', $code))->assertOk();

        $response->assertSeeText('status=confirmed')->assertSeeText("key={$key}")->assertSeeText("copy={$copy}");
    }

    public function test_a_cancelled_folder_is_not_found(): void
    {
        [$project, $code] = $this->waitingProject($this->actor());

        $this->sendReport($project, $code);
        $this->dispatch(new CancelProjectLinkCommand($project->id));
        $this->withExceptionHandling();

        $this->get(route('projects.link-status', $code))->assertNotFound();
    }
}

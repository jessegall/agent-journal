<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\CancelLocalProjectSetupController;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CancelLocalProjectSetupController::class)]
final class CancelLocalProjectSetupControllerTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_cancel_withdraws_the_project_that_waits_on_its_folder_and_its_command(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new']);

        $this->from('/chats/new')->delete('/setup/local')->assertRedirect('/chats/new');

        $this->assertSame(0, Project::query()->count());
        $this->assertNull(session('setup.project'));
    }

    public function test_a_project_whose_folder_was_linked_meanwhile_stays(): void
    {
        $this->actor();
        $this->post('/setup/local', ['next' => '/chats/new']);

        $project = Project::query()->firstOrFail();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());

        $this->from('/chats/new')->delete('/setup/local')->assertRedirect('/chats/new');

        $this->assertModelExists($project);
        $this->assertNull(session('setup.project'));
    }
}

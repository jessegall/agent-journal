<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Routes;

use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Http\Controllers\PreviewCheckController;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PreviewCheckController::class)]
final class PreviewCheckControllerTest extends EngineTestCase
{
    public function test_a_preview_reports_an_unavailable_folder_without_saving_or_triggering_an_automation(): void
    {
        $actor = $this->actor();
        $home = $this->domain(InboxesApi::class)->create(label: 'Website', members: [$actor]);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));

        $response = $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => "project:{$project->id}",
            'command' => 'npm test',
        ]);

        $response->assertSuccessful()->assertJsonPath('status', CheckStatus::CouldNotRun->value);
        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_writable_chat_does_not_grant_preview_access_to_another_users_project(): void
    {
        $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Private site')));
        $viewer = $this->actor();
        $home = $this->domain(InboxesApi::class)->create(label: 'Website', members: [$viewer]);

        $this->assertThrows(fn () => $this->postJson('/automation-checks/preview', [
            'place' => "inbox:{$home->id}",
            'target' => "project:{$project->id}",
            'command' => 'npm test',
        ]), AuthorizationException::class);
    }
}

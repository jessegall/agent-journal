<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\StartLocalProjectSetupController;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartLocalProjectSetupController::class)]
final class StartLocalProjectSetupControllerTest extends EngineTestCase
{
    public function test_the_folder_card_makes_a_project_waiting_on_its_link_and_shows_its_command(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/projects/add/local'])->assertRedirect('/projects/add/local');

        $project = Project::query()->newestNumberFirst()->firstOrFail();

        $this->assertTrue($project->linkCommand()->isDefined());
    }

    public function test_the_line_that_links_the_folder_can_open_the_journal_there_at_once(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new'])->assertRedirect('/chats/new');

        $project = Project::query()->newestNumberFirst()->firstOrFail();
        $openingCommand = str_replace('" | sh', '?opens=1" | sh', $project->linkCommand()->get());

        $this->assertSame($openingCommand, $project->linkAndOpenCommand()->get());
    }
}

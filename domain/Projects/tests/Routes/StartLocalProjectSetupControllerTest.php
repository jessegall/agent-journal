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

    public function test_starting_again_goes_on_with_the_project_that_still_waits_on_its_folder(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new']);

        $waiting = Project::query()->sole();

        $this->post('/setup/local', ['next' => '/projects/add/local'])->assertRedirect('/projects/add/local');

        $this->assertSame($waiting->id, Project::query()->sole()->id);
    }

    public function test_starting_again_after_the_command_ended_makes_a_new_project_in_place_of_the_old_one(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/chats/new']);

        $ended = Project::query()->sole();

        $this->travel(1)->hours();
        $this->post('/setup/local', ['next' => '/chats/new'])->assertRedirect('/chats/new');

        $started = Project::query()->sole();

        $this->assertNotSame($ended->id, $started->id);
        $this->assertTrue($started->linkCommand()->isDefined());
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

<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\ChoosesLinkActions;
use Domain\Projects\Tests\Support\SeedsLinks;
use Inertia\Testing\AssertableInertia;

#[PageTest(LocalProjectSetupPage::class)]
final class LocalProjectSetupPageTest extends EngineTestCase
{
    use ChoosesLinkActions;
    use SeedsLinks;

    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/LocalProject')
            ->where('header.stage', 2)
            ->where('linkCommand.command', fn (string $command): bool => str_contains($command, '/projects/link/'))
            ->has('linkCommand.expiresAt')
            ->missing('linkCommand.notice')
            ->where('isLinked', false));
    }

    public function test_a_reported_folder_waits_in_the_step_for_its_confirmation(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());

        $choices = ProjectActionsData::linkReportChoicesOf($project->fresh());

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('linkCommand.command')
            ->missing('linkCommand.expiresAt')
            ->where('linkCommand.notice.title', __('projects.pages.setups.local.reported_title'))
            ->where('linkCommand.notice.actions.0.href', $choices[0]->href)
            ->where('linkCommand.notice.actions.1.href', $choices[1]->href)
            ->where('isLinked', false));
    }

    public function test_the_step_moves_on_once_the_reported_folder_is_confirmed(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());

        $this->dispatch($this->linkChoice($project->id, ProjectLinkChoice::Confirm));

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('linkCommand.command')
            ->missing('linkCommand.notice')
            ->where('isLinked', true));
    }

    public function test_a_command_that_ran_out_offers_a_new_one_instead_of_an_empty_command(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->travel(11)->minutes();

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('linkCommand.command')
            ->missing('linkCommand.expiresAt')
            ->where('linkCommand.notice.title', __('projects.pages.setups.local.ended_title'))
            ->where('linkCommand.notice.actions.0.href', route('projects.link', $project->id))
            ->where('isLinked', false));
    }

    /**
     * The project the setup's command way made.
     */
    private function setupProject(): Project
    {
        $this->post('/setup/local', ['next' => '/setup/local']);

        return Project::query()->firstOrFail();
    }
}

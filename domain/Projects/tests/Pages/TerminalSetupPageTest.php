<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Commands\NoteMissingPrograms\NoteMissingProgramsCommand;
use Domain\Projects\Http\Pages\Setups\TerminalSetupPage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalSetupPage::class)]
final class TerminalSetupPageTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_step_gives_one_command_that_links_the_folder_and_opens_the_journal(): void
    {
        $this->actor();

        $this->setupProject();

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Terminal')
            ->where('layout.title', __('projects.pages.setups.terminal.title'))
            ->where('startSection.command', str_contains(?, 'opens=1'))
            ->has('startSection.expiresAt')
            ->where('startSection.linked', null)
            ->where('backHref', route('setup.done', absolute: false)));
    }

    public function test_a_linked_folder_is_named_with_its_machine_while_its_chat_is_waited_for(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get(), '/Users/maya/garden-planner');

        $line = __('projects.pages.setups.terminal.on_machine_line', ['machine' => 'laptop']);

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.command', null)
            ->where('startSection.linked.name', 'garden-planner')
            ->where('startSection.linked.line', $line));
    }

    public function test_a_machine_without_a_program_is_shown_how_to_get_one(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());
        $this->dispatch(new NoteMissingProgramsCommand($project->id));

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('startSection.linked.title', __('projects.pages.setups.terminal.no_program_title'))
            ->where('startSection.linked.installers.0.command', static fn (string $command): bool => str_ends_with(
                $command,
                '| sh && journal claude',
            )));
    }

    /**
     * The project the step's command waits on.
     */
    private function setupProject(): Project
    {
        $this->post('/setup/local', ['next' => '/setup/local']);

        return Project::query()->firstOrFail();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Domain\Projects\Jobs\InspectFolder;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectAddedDialog::class)]
final class ProjectAddedDialogTest extends EngineTestCase
{
    public function test_the_last_step_shows_the_project_that_was_added_also_when_a_newer_one_stands_beside_it_with_add_another_and_done_and_closes_with_it_chosen(): void
    {
        config(['projects.host_folder' => '/Users/someone/projects']);

        Bus::fake([InspectFolder::class]);

        $this->actor();

        $atlas = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Atlas', folder: '/Users/someone/projects/atlas')),
        );

        $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Borealis', folder: '/Users/someone/projects/borealis'),
            ),
        );

        $url = route('projects.index');

        $dialog = DialogReferenceData::forRecord(
            ProjectAddedDialog::class,
            $atlas->id,
        );

        $this->assertDialog($url, $dialog, fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.closeValues', ['project' => $atlas->id])
            ->where('dialog.step.path', 'components/setups/ProjectsConnectedStep')
            ->where('dialog.layout.isFinished', true)
            ->where('dialog.layout.primary.label', __('projects.pages.add_project.done_label'))
            ->where('dialog.layout.title', __('projects.project_added_dialog.title', ['name' => 'Atlas']))
            ->where('dialog.shownStep', [
                'step' => 3,
                'count' => 3,
            ])
            ->where('dialog.anotherStep.dialog.key', DialogReferenceData::to(AddProjectDialog::class)->key)
            ->where('dialog.nextStep.href', null));
    }
}

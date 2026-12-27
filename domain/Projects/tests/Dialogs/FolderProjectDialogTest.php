<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Data\FolderPickerData;
use Domain\Projects\Enums\FolderLinkWay;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Http\Dialogs\LocalProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SharesHomeFolder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderProjectDialog::class)]
final class FolderProjectDialogTest extends EngineTestCase
{
    use SharesHomeFolder;

    public function test_the_folder_step_opens_in_the_dialog_over_the_projects_with_the_setup_s_ways(): void
    {
        $this->actor();

        $this->shareHomeFolder();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            FolderProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/setups/FolderStep')
            ->where('dialog.layout.title', FolderPickerData::title())
            ->where('dialog.layout.options.0.choice', FolderLinkWay::Picker->value)
            ->where('dialog.layout.options.1.choice', FolderLinkWay::Command->value)
            ->where('dialog.layout.back.dialog.key', DialogReferenceData::to(AddProjectDialog::class)->key)
            ->where('dialog.folder.isBridgeOn', true)
            ->where(
                'dialog.connectedStep.dialog.key', DialogReferenceData::to(ProjectAddedDialog::class)->key,
            )
            ->where('dialog.commandStep.dialog.key', DialogReferenceData::to(LocalProjectDialog::class)->key)
            ->missing('dialog.folderListing'));
    }

    public function test_the_picker_reads_the_folders_alone(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            FolderProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.folderListing.path', $home)
            ->where('dialog.folderListing.folders', [$home.'/code'])
            ->missing('dialog.layout'), only: 'folderListing');
    }

    public function test_choosing_a_folder_makes_the_project_and_goes_on_to_the_dialog_s_last_step(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $response = $this->from(route('projects.index'))->post(route('setup.connect.folder.store'), [
            'folder' => $home.'/code/site',
            'nextDialog' => DialogReferenceData::to(ProjectAddedDialog::class)->key,
        ]);

        $project = Project::query()->firstOrFail();

        $response->assertRedirect(route('projects.index'))->assertInertiaFlash('dialog.recordId', $project->id);

        $this->assertSame('site', $project->name);
    }

    public function test_a_next_address_on_another_site_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $home = $this->shareHomeFolder();

        $this->post(route('setup.connect.folder.store'), [
            'folder' => $home.'/code/site',
            'next' => '//elsewhere.test/',
        ])
            ->assertSessionHasErrors('next');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Http\Dialogs\LocalProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Domain\Projects\Models\Project;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LocalProjectDialog::class)]
final class LocalProjectDialogTest extends EngineTestCase
{
    public function test_the_command_way_shows_its_command_in_the_dialog_and_waits_for_the_link(): void
    {
        $this->actor();

        $next = DialogReferenceData::to(LocalProjectDialog::class)->key;

        $this->post(
            route('setup.connect.local.store'),
            ['nextDialog' => $next],
        )->assertInertiaFlash('dialog.key', $next);

        $project = Project::query()->firstOrFail();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            LocalProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/setups/LocalProjectStep')
            ->where('dialog.layout.title', LinkCommandData::title())
            ->where('dialog.layout.back.dialog.key', DialogReferenceData::to(FolderProjectDialog::class)->key)
            ->where('dialog.linkCommand.command', str_contains(?, '/install/'))
            ->where('dialog.linkCommand.isLinked', false)
            ->where('dialog.nextStep.dialog.key', DialogReferenceData::to(ProjectAddedDialog::class)->key));
    }
}

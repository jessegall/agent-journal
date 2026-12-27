<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\FolderProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddProjectDialog::class)]
final class AddProjectDialogTest extends EngineTestCase
{
    public function test_adding_a_project_is_a_dialog_page_with_a_card_for_each_way(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/dialog/DialogChoice')
            ->where('dialog.choice.layout.title', __('projects.add_project_dialog.question'))
            ->where('dialog.shownStep', [
                'step' => 1,
                'count' => 3,
            ])
            ->where('dialog.choice.layout.options.0.dialog.key', DialogReferenceData::to(NewProjectDialog::class)->key)
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to(FolderProjectDialog::class)->key,
                ),
            ));
    }
}

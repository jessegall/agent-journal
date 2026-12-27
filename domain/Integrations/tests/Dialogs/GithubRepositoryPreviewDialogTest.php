<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubConnectingDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoryPreviewDialog::class)]
final class GithubRepositoryPreviewDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_chosen_repository_shows_in_the_dialog_and_its_clone_goes_on_to_the_dialog_s_wait(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoryPreviewDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.preview.repository', self::READABLE_REPOSITORY)
            ->where('dialog.preview.branch', self::READABLE_BRANCH)
            ->has('dialog.branchPicker.branches', self::UNNAMED_BRANCH_COUNT + 3)
            ->where('dialog.layout.back.dialog.key', DialogReferenceData::to(GithubRepositoriesDialog::class)->key)
            ->where(
                'dialog.connectingStep.dialog.key',
                DialogReferenceData::to(GithubConnectingDialog::class)->key,
            ), ['repository' => self::READABLE_REPOSITORY]);
    }
}

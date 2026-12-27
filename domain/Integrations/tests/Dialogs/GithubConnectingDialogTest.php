<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Http\Dialogs\GithubConnectingDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubConnectingDialog::class)]
final class GithubConnectingDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_dialog_waits_while_the_repository_is_copied_and_goes_on_to_the_project_added(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => $import->id,
        ]]);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubConnectingDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/setups/GithubConnectingStep')
            ->where('dialog.layout.line', self::READABLE_REPOSITORY)
            ->where('dialog.importStatus', 'cloning')
            ->where('dialog.nextStep.dialog.key', DialogReferenceData::to(ProjectAddedDialog::class)->key)
            ->where('dialog.retryStep.dialog.key', DialogReferenceData::to(GithubRepositoriesDialog::class)->key));
    }
}

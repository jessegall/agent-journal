<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubCommandDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubCommandDialog::class)]
final class GithubCommandDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_command_shows_in_the_dialog_and_goes_on_to_the_repositories_there(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubCommandDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/setups/GithubCommandStep')
            ->where('dialog.githubCommand.command', str_contains(?, '/github/'))
            ->where('dialog.isConnected', false)
            ->where('dialog.nextStep.dialog.key', DialogReferenceData::to(GithubRepositoriesDialog::class)->key));
    }

    public function test_a_command_that_ran_out_makes_place_for_a_new_one(): void
    {
        $account = $this->waitingAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->travel(11)->minutes();

        $ended = $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubCommandDialog::class,
        ), fn (AssertableInertia $page) => $page->where(
            'dialog.githubCommand.command',
            null,
        )->has('dialog.githubCommand.renewal'),
        );

        $this->post($ended['githubCommand']['renewal']['href'])->assertRedirect();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubCommandDialog::class,
        ), fn (AssertableInertia $page) => $page->where(
            'dialog.githubCommand.command',
            str_contains(?, '/github/'),
        ),
        );
    }
}

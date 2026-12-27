<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubCommandDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Dialogs\GithubTokenDialog;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubProjectDialog::class)]
final class GithubProjectDialogTest extends EngineTestCase
{
    public function test_the_github_way_opens_in_the_dialog_over_the_projects_with_the_setup_s_choices(): void
    {
        $this->actor();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.owner', 'Integrations')
            ->where('dialog.step.path', 'components/setups/GithubStep')
            ->where('dialog.layout.title', GithubSetupPage::stepTitle())
            ->where('dialog.layout.options.0.choice', GithubSetupPage::COMMAND)
            ->where('dialog.layout.options.1.choice', GithubSetupPage::TOKEN)
            ->where('dialog.commandStep.dialog.key', DialogReferenceData::to(GithubCommandDialog::class)->key)
            ->where('dialog.tokenStep.dialog.key', DialogReferenceData::to(GithubTokenDialog::class)->key));
    }

    public function test_the_command_way_makes_the_account_and_goes_on_to_its_command_in_the_dialog(): void
    {
        $this->actor();

        $next = DialogReferenceData::to(GithubCommandDialog::class)->key;

        $this->post(route('setup.connect.github.account.store'), ['nextDialog' => $next])
            ->assertInertiaFlash('dialog.key', $next);
    }
}

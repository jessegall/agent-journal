<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Data\GithubTokenData;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Dialogs\GithubTokenDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubTokenDialog::class)]
final class GithubTokenDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_token_form_opens_in_the_dialog_and_a_token_goes_on_to_the_repositories_there(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->actor();

        $next = DialogReferenceData::to(GithubRepositoriesDialog::class)->key;

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubTokenDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.layout.title', GithubTokenData::title())
            ->where('dialog.layout.back.dialog.key', DialogReferenceData::to(GithubProjectDialog::class)->key)
            ->where('dialog.token.tokenLabel', __('integrations.pages.setups.github_token.token_label'))
            ->where('dialog.repositoriesStep.dialog.key', $next));

        $this->post(route('setup.connect.github.account.store'), [
            'token' => 'a-pasted-fake-token',
            'nextDialog' => $next,
        ])
            ->assertInertiaFlash('dialog.key', $next);
    }
}

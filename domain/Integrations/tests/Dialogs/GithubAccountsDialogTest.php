<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubAccountsDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubAccountsDialog::class)]
final class GithubAccountsDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_viewer_with_github_connected_chooses_an_account_or_connects_another(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubAccountsDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.layout.title', __('integrations.pages.add_project.github_accounts.title'))
            ->has('dialog.layout.options', 2)
            ->where('dialog.layout.options.0.title', self::FAKE_LOGIN)
            ->where('dialog.layout.options.0.line', str_ends_with(?, self::FAKE_LOGIN))
            ->where('dialog.layout.options.0.choice', $account->id)
            ->where('dialog.layout.options.1.dialog.key', DialogReferenceData::to(GithubProjectDialog::class)->key));
    }

    public function test_adding_a_project_from_github_opens_on_the_repositories_of_one_account_and_on_the_choice_of_several(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();

        $this->assertOpensOn(GithubProjectDialog::class);

        $this->connectedAccount($actor);

        $this->assertOpensOn(GithubRepositoriesDialog::class);

        $this->namedAccount($actor, 'Build checker', 'a-second-fake-token');

        $this->assertOpensOn(GithubAccountsDialog::class);
    }

    /**
     * Checks that adding a project from GitHub opens on the dialog.
     *
     * @param  class-string  $dialog
     */
    private function assertOpensOn(string $dialog): void
    {
        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to($dialog)->key,
                ),
            ));
    }
}

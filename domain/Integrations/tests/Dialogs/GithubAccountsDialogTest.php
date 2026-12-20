<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubAccountsDialog;
use Domain\Integrations\Http\Dialogs\GithubProjectDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GithubAccountsDialog::class)]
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
            ->where('dialog.layout.options.0.choice', $account->id)
            ->where('dialog.layout.options.1.dialog.key', DialogReferenceData::to(GithubProjectDialog::class)->key));
    }

    public function test_adding_a_project_from_github_opens_on_the_accounts_only_once_one_is_connected(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to(GithubProjectDialog::class)->key,
                ),
            ));

        $this->connectedAccount($actor);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to(GithubAccountsDialog::class)->key,
                ),
            ));
    }
}

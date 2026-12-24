<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GithubRepositoriesDialog::class)]
final class GithubRepositoriesDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_repositories_load_in_the_dialog_after_it_shows(): void
    {
        $this->fakeSecrets();

        Http::fake(['api.github.com/user/repos*' => Http::response([
            [
                'full_name' => self::READABLE_REPOSITORY,
                'private' => false,
                'updated_at' => '2026-12-11T10:00:00Z',
            ],
        ])]);

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoriesDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/setups/GithubRepositoriesStep')
            ->where('dialog.layout.line', str_ends_with(?, self::FAKE_LOGIN))
            ->where('dialog.previewStep.dialog.key', DialogReferenceData::to(GithubRepositoryPreviewDialog::class)->key)
            ->missing('dialog.listing'));

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoriesDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.listing.repositories.0.fullName', self::READABLE_REPOSITORY), only: 'listing');
    }

    public function test_without_a_choice_it_shows_the_one_account_and_says_why_an_expired_token_lists_nothing(): void
    {
        $this->fakeSecrets();
        Http::fake(['api.github.com/user/repos*' => Http::response(['message' => 'Bad credentials'], 401)]);
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoriesDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.listing.failure',
                __('integrations.repository_import_refused.token_expired'),
            ), only: 'listing');
    }
}

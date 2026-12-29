<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Http\Dialogs\GithubConnectingDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoryPreviewDialog::class)]
final class GithubRepositoryPreviewDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string GONE_REPOSITORY = 'octo-test/nowhere';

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

    public function test_an_empty_repository_shows_its_default_branch_as_empty(): void
    {
        $this->fakeSecrets();
        $this->fakeEmptyRepository();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoryPreviewDialog::class,
        ), static fn (AssertableInertia $page) => $page
            ->where('dialog.preview.commit', null)
            ->where('dialog.branchPicker.branches.0.name', self::READABLE_BRANCH)
            ->where('dialog.branchPicker.branches.0.line', __('integrations.repository_branch.empty')),
            ['repository' => self::EMPTY_REPOSITORY]);
    }

    public function test_a_repository_that_is_refused_says_why_in_the_step_and_is_asked_for_once(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => null,
        ]]);
        $this->withExceptionHandling();

        $page = route('integrations.index');
        $key = DialogReferenceData::to(GithubRepositoryPreviewDialog::class)->key;

        $this->followingRedirects()->from($page)->withHeaders([DialogRequest::DIALOG => $key])
            ->get($page.'?repository='.self::GONE_REPOSITORY)
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $shown) => $shown
                ->where('dialog.preview', null)
                ->whereType('dialog.branchPicker.failure', 'string'));

        $asked = Http::recorded(
            static fn (Request $sent): bool => str_contains($sent->url(), self::GONE_REPOSITORY),
        );

        $this->assertCount(1, $asked);
    }
}

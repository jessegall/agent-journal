<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubRepositoriesDialog::class)]
final class GithubRepositoriesDialogTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * How many repositories the account reads.
     */
    private int $repositoryCount = 0;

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
            ->where('dialog.picking.href', route('setup.connect.github.repositories.store'))
            ->where('dialog.check.status', 'none')
            ->missing('dialog.listing'));

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoriesDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.listing.repositories.0.fullName', self::READABLE_REPOSITORY), only: 'listing');
    }

    public function test_a_repository_that_passed_its_access_check_goes_on_to_a_new_chat_about_its_project(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => null]])
            ->post(route('setup.connect.github.repositories.store'), [
                'repository' => self::READABLE_REPOSITORY,
                'next' => '/integrations',
            ]);

        $import = RepositoryImport::query()->firstOrFail();

        $this->assertDialog(route('integrations.index'), DialogReferenceData::to(
            GithubRepositoriesDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.check.status', 'passed')
            ->where('dialog.check.nextStep.href', route('projects.new_chat', $import->project_id->get())));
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

    public function test_a_repository_after_the_first_hundred_is_listed_and_a_list_that_is_cut_off_says_so(): void
    {
        $this->fakeSecrets();
        $this->fakeRepositoriesOf(250);
        $this->fakeGithub();

        $this->connectedAccount($this->actor());

        $dialog = DialogReferenceData::to(GithubRepositoriesDialog::class);

        $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.listing.repositories', 250)
            ->where('dialog.listing.repositories.249.fullName', 'acme/shop-250')
            ->where('dialog.listing.note', null), only: 'listing');

        $this->app->make(Repository::class)->flush();
        $this->repositoryCount = 1200;

        $this->assertDialog(route('integrations.index'), $dialog, fn (AssertableInertia $page) => $page
            ->has('dialog.listing.repositories', RepositoryListReader::COUNT_LIMIT)
            ->where('dialog.listing.note', RepositoryPickerData::cutOffNote()), only: 'listing');
    }

    /**
     * Plays an account that reads that many repositories, a hundred in one answer.
     */
    private function fakeRepositoriesOf(int $count): void
    {
        $this->repositoryCount = $count;

        Http::fake(['api.github.com/user/repos*' => function (Request $request): PromiseInterface {
            $numbers = array_slice(range(1, $this->repositoryCount), ((int) $request['page'] - 1) * 100, 100);

            return Http::response(array_map(static fn (int $number): array => [
                'full_name' => "acme/shop-{$number}",
                'private' => false,
                'updated_at' => '2026-12-11T10:00:00Z',
            ], $numbers));
        }]);
    }
}

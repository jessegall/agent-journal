<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Http\Pages\Setups\GithubConnectingSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;

#[Tests(GithubConnectingSetupPage::class)]
final class GithubConnectingSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_step_waits_while_the_repository_is_copied(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $data = CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY]);
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $data));

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => $import->id]])
            ->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubConnecting')
                ->where('layout.line', self::READABLE_REPOSITORY)
                ->where('importStatus', 'cloning'));
    }

    public function test_a_copy_that_failed_says_so_and_offers_the_repositories_again(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $dataData = CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY]);
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $dataData));
        $failedData = UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Failed]);

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, $failedData, None::create()));

        $this->withSession(['setup.github' => ['accountId' => $account->id, 'importId' => $import->id]])
            ->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('importStatus', RepositoryImportStatus::Failed->value)
                ->where('retryHref', route('setup.connect.github.repositories')));
    }
}

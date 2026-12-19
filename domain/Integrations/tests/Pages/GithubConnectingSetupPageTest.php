<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Enums\StepStatus;
use Domain\Integrations\Http\Pages\Setups\GithubConnectingSetupPage;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;

#[PageTest(GithubConnectingSetupPage::class)]
final class GithubConnectingSetupPageTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_step_waits_while_the_repository_is_copied(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $data = $this->importData();
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $data));

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => $import->id,
        ]])
            ->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('setups/GithubConnecting')
                ->where('layout.line', self::READABLE_REPOSITORY)
                ->where('importStatus', 'cloning')
                ->where('importSteps.0.status', StepStatus::Current->value)
                ->where('importSteps.1.status', StepStatus::Waiting->value));
    }

    public function test_the_step_shows_each_step_of_the_clone_as_it_comes(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $data = $this->importData();
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $data));

        $session = ['setup.github' => [
            'accountId' => $account->id,
            'importId' => $import->id,
        ]];

        $attemptData = StartCloneAttemptData::new(hash('sha256', 'token'));

        $this->dispatch(new StartCloneAttemptCommand($import->id, $attemptData));

        $this->withSession($session)->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('importSteps.0.status', StepStatus::Done->value)
                ->where('importSteps.1.status', StepStatus::Current->value));

        $clonedData = UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Cloned);

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, $clonedData));

        $this->withSession($session)->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('importSteps.0.status', StepStatus::Done->value)
                ->where('importSteps.1.status', StepStatus::Done->value));
    }

    public function test_a_copy_that_failed_says_so_and_offers_the_repositories_again(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $dataData = $this->importData();
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $dataData));
        $failedData = UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Failed);

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, $failedData));

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => $import->id,
        ]])
            ->get(route('setup.connect.github.connecting'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('importStatus', RepositoryImportStatus::Failed->value)
                ->where('importSteps.0.status', StepStatus::Failed->value)
                ->where('retryHref', route('setup.connect.github.repositories')));
    }
}

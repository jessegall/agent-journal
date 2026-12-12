<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;

#[Tests(CreateRepositoryImportCommand::class)]
final class CreateRepositoryImportTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_readable_repository_becomes_a_waiting_import_and_a_clone_is_queued(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $this->recordEvents();
        config(['journal.integrations.projects_root' => '/srv/test/projects']);
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        $import = $this->dispatch(new CreateRepositoryImportCommand($actor->getKey(), $account->id, CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY])));

        $this->assertSame(RepositoryImportStatus::Waiting, $import->status);
        $this->assertSame('/srv/test/projects/octo-test/hello', $import->folder);
        $this->assertRaised(RepositoryImportCreated::class, fn (RepositoryImportCreated $event) => $event->importId === $import->id);
        Bus::assertDispatched(CloneRepository::class, fn (CloneRepository $job) => $job->importId === $import->id);
    }

    public function test_a_repository_the_account_cannot_read_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $command = new CreateRepositoryImportCommand($actor->getKey(), $account->id, CreateRepositoryImportData::from(['repository' => 'someone/private']));

        $this->assertThrows(fn () => $this->dispatch($command), RepositoryImportRefused::class);
        $this->assertDatabaseCount('repository_imports', 0);
        Bus::assertNotDispatched(CloneRepository::class);
    }

    public function test_a_repository_that_escapes_out_of_the_folder_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);
        $command = new CreateRepositoryImportCommand($actor->getKey(), $account->id, CreateRepositoryImportData::from(['repository' => '../..']));

        $this->assertThrows(fn () => $this->dispatch($command), RepositoryImportRefused::class);
    }

    public function test_an_account_still_waiting_for_its_token_is_refused(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $actor = $this->actor();
        $account = $this->waitingAccount($actor);
        $command = new CreateRepositoryImportCommand($actor->getKey(), $account->id, CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY]));

        $this->assertThrows(fn () => $this->dispatch($command), IntegrationAccountRefused::class);
    }
}

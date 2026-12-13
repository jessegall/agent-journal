<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use PhpOption\None;

#[Tests(UpdateRepositoryImportCommand::class)]
final class UpdateRepositoryImportTest extends EngineTestCase
{
    use SeedsIntegrations;

    private Actor $owner;

    public function test_a_cloned_import_becomes_a_project_once(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Cloned]), None::create()));

        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseHas('projects', ['name' => 'hello']);
        $this->assertDatabaseHas('project_storage', ['location' => $import->folder]);
        $this->assertDatabaseMissing('repository_imports', ['id' => $import->id, 'project_id' => null]);
    }

    public function test_a_failed_import_makes_no_project(): void
    {
        $import = $this->waitingImport();

        $updated = $this->dispatch(new UpdateRepositoryImportCommand($import->id, UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Failed]), None::create()));

        $this->assertSame(RepositoryImportStatus::Failed, $updated->status);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_an_import_that_ended_cannot_move_again(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Failed]), None::create()));

        $command = new UpdateRepositoryImportCommand($import->id, UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Cloned]), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), RepositoryImportRefused::class);
    }

    private function waitingImport(): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->owner = $this->actor();

        $account = $this->connectedAccount($this->owner);

        return $this->dispatch(new CreateRepositoryImportCommand($account->id, CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY])));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateClonedProject\CreateClonedProjectCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Support\Facades\Bus;

#[Tests(CreateClonedProjectCommand::class)]
final class CreateClonedProjectTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_project_is_created_and_recorded_on_the_cloned_import(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();
        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $import = $this->dispatch(new CreateRepositoryImportCommand($owner->getKey(), $account->id, CreateRepositoryImportData::from(['repository' => self::READABLE_REPOSITORY])));
        $data = CreateProjectData::from(['name' => 'hello', 'folder' => $import->folder]);

        $cloned = $this->dispatch(new CreateClonedProjectCommand($owner->getKey(), $import->id, $data));

        $this->assertSame(RepositoryImportStatus::Cloned, $cloned->status);

        $this->assertDatabaseHas('projects', [
            'id' => $cloned->projectId->get(),
            'name' => 'hello',
            'folder' => $import->folder,
        ]);
    }
}

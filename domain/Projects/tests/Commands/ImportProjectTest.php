<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ImportDestinationStatus;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ImportProjectCommand::class)]
final class ImportProjectTest extends EngineTestCase
{
    use SeedsStorage;

    private const string REMOTE = 'https://github.com/octo-test/atlas.git';

    private const string BRANCH = 'version-6';

    public function test_the_project_is_named_after_its_repository_and_waits_for_its_files(): void
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $this->recordEvents();

        $fill = $this->dispatch(new ImportProjectCommand(CreateProjectData::clonedFrom(self::REMOTE, self::BRANCH)));
        $project = Project::query()->findOrFail($fill->projectId);

        $this->assertSame('atlas', $project->name);
        $this->assertSame(self::REMOTE, $project->remote->get());
        $this->assertSame(self::BRANCH, $project->branch->get());
        $this->assertSame(ImportDestinationStatus::Preparing, $project->importDestination($fill->id)->status);
        $this->assertRaised(ProjectCreated::class);

        Bus::assertDispatched(PrepareProjectVolume::class);
    }
}

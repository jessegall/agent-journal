<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

#[Tests(PrepareProjectRepository::class)]
final class PrepareProjectRepositoryTest extends EngineTestCase
{
    use SeedsStorage;

    private SeenDocker $docker;

    public function test_the_volume_gets_an_empty_repository_before_it_is_ready_and_the_project_can_be_chosen(): void
    {
        $project = $this->creating();

        $this->runJob($project);

        $storage = $project->allVolumeStorages()->sole();
        $clones = $this->clonesInto($storage->location);

        $this->assertCount(1, $clones);
        $this->assertFalse($clones[0]->environment->has('REMOTE'));
        $this->assertSame(ProjectStorageStatus::Ready, $storage->fresh()->status);
        $this->assertSame(StorageOperationStatus::Done, $project->allOperations()->sole()->status);
        $this->assertTrue(Project::query()->withReadySource()->whereKey($project->id)->exists());
    }

    public function test_on_a_fresh_installation_the_folder_the_repository_work_mounts_is_made_first(): void
    {
        $uploads = sys_get_temp_dir().'/uploads-'.Str::random(8);

        config(['projects.transfers_folder' => "{$uploads}/transfers"]);

        $project = $this->creating();

        $this->runJob($project);

        $this->assertDirectoryExists("{$uploads}/transfers");
        $this->assertSame(StorageOperationStatus::Done, $project->allOperations()->sole()->status);
    }

    public function test_a_repository_that_could_not_be_made_fails_the_work_and_the_volume_stays_unready(): void
    {
        $project = $this->creating();

        $this->docker->containerExitCodes = [count($this->docker->startedContainers) => 1];

        $this->runJob($project);

        $operation = $project->allOperations()->sole();

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(__('projects.refused.repository_not_started'), $operation->outcome->get());
        $this->assertNotSame(ProjectStorageStatus::Ready, $project->allVolumeStorages()->sole()->status);
    }

    /**
     * A new project whose volume and repository are written down and not made yet.
     */
    private function creating(): Project
    {
        $this->actor();

        $this->docker = $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => 'Garden planner',
            'startsRepository' => true,
        ])));

        return Project::query()->findOrFail($created->id);
    }

    /**
     * Runs the project's repository work at once.
     */
    private function runJob(Project $project): void
    {
        $operation = $project->allOperations()->sole();

        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectRepository($project->id, $operation->id));
    }

    /**
     * The containers started to make a repository in the volume.
     *
     * @param  string  $volume
     * @return list<ContainerStart>
     */
    private function clonesInto(string $volume): array
    {
        $clones = array_filter(
            $this->docker->startedContainers,
            static fn (ContainerStart $start): bool => ($start->environment->valueOf('MODE')->getOrElse('')) === 'clone',
        );

        return array_values(array_filter($clones, self::mountsVolume(?, $volume)));
    }

    /**
     * Whether the container has the volume mounted.
     */
    private static function mountsVolume(ContainerStart $start, string $volume): bool
    {
        foreach ($start->mounts as $mount) {
            if ($mount->source->isSameAs(new Some($volume))) {
                return true;
            }
        }

        return false;
    }
}

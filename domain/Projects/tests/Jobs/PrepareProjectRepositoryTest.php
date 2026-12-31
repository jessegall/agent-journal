<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareProjectRepository::class)]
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

    public function test_a_project_with_a_remote_is_cloned_on_its_branch(): void
    {
        $remote = 'https://github.com/octo-test/atlas.git';
        $project = $this->creatingFrom(CreateProjectData::new('Atlas', true, $remote, branch: 'version-6'));

        $this->runJob($project);

        $clones = $this->clonesInto($project->allVolumeStorages()->sole()->location);

        $this->assertCount(1, $clones);
        $this->assertSame($remote, $clones[0]->environment->valueOf('REMOTE')->get());
        $this->assertSame('version-6', $clones[0]->environment->valueOf('BRANCH')->get());
    }

    public function test_a_remote_written_for_ssh_is_cloned_on_the_web_for_who_started_it(): void
    {
        $project = $this->creatingFrom(
            CreateProjectData::new('Atlas', true, 'git@git.example.com:octo-test/atlas.git', branch: 'main'),
        );

        $this->runJob($project);

        $clones = $this->clonesInto($project->allVolumeStorages()->sole()->location);

        $this->assertSame('https://git.example.com/octo-test/atlas.git', $project->fresh()->remote->get());

        $this->assertSame(
            'https://git.example.com/octo-test/atlas.git',
            $clones[0]->environment->valueOf('REMOTE')->get(),
        );

        $this->assertFalse($clones[0]->environment->has('GIT_CONFIG_COUNT'));
        $this->assertSame($project->actor_id, $project->allOperations()->sole()->starter_actor_id->get());
    }

    public function test_a_repository_that_could_not_be_made_fails_the_work_and_the_volume_stays_unready(): void
    {
        $project = $this->creating();

        $this->docker->containerExitCodes = [count($this->docker->startedContainers) => 1];
        $this->docker->errors = "a first line\nsh: can't read private-paths.sh\n";

        Log::spy();

        $this->runJob($project);

        Log::shouldHaveReceived('error')->withArgs(
            static fn (string $line): bool => str_ends_with($line, "sh: can't read private-paths.sh"),
        );

        $operation = $project->allOperations()->sole();

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(__('projects.refused.repository_not_started'), $operation->outcome->get());
        $this->assertSame(ProjectStorageStatus::Failed, $project->allVolumeStorages()->sole()->status);
    }

    #[TestWith([''])]
    #[TestWith(['https://github.com/octo-test/atlas.git'])]
    public function test_a_project_whose_repository_failed_can_be_deleted_at_once(string $remote): void
    {
        $project = $remote === ''
            ? $this->creating()
            : $this->creatingFrom(CreateProjectData::new('Atlas', true, $remote, branch: 'main'));

        $this->docker->containerExitCodes = [count($this->docker->startedContainers) => 1];

        $this->runJob($project);

        $this->assertSame(ProjectStorageStatus::Failed, $project->allVolumeStorages()->sole()->status);

        $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));

        $this->assertFalse(Project::query()->whereKey($project->id)->exists());
    }

    /**
     * A new project whose volume and repository are written down and not made yet.
     */
    private function creating(): Project
    {
        return $this->creatingFrom(CreateProjectData::new('Garden planner', true));
    }

    /**
     * A new project of the values whose volume and repository are written down and not made yet.
     */
    private function creatingFrom(CreateProjectData $data): Project
    {
        $this->actor();

        $this->docker = $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand($data));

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
            static fn (
                ContainerStart $start,
            ): bool => ($start->environment->valueOf('MODE')->getOrElse('')) === 'clone',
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

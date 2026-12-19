<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;

#[Tests(RemoveProjectLeftover::class)]
final class RemoveProjectLeftoverTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_volumes_of_a_deleted_project_go_and_its_leftovers_are_marked_cleaned(): void
    {
        $this->actor();

        [$deletedId, $volume, $docker] = $this->deletedProjectWithCopy();

        $this->runJob($deletedId);

        $this->assertSame([$volume], $docker->removedVolumes);
        $this->assertTrue(ProjectLeftover::query()->findOrFail($deletedId)->is_cleaned);
    }

    public function test_a_volume_whose_files_changed_after_the_delete_was_agreed_is_left_for_unused_files(): void
    {
        $this->actor();

        [$deletedId, , $docker] = $this->deletedProjectWithCopy();

        $docker->output = 'fingerprint of-other-files';

        $this->runJob($deletedId);

        $this->assertSame([], $docker->removedVolumes);
        $this->assertTrue(ProjectLeftover::query()->findOrFail($deletedId)->is_cleaned);
    }

    public function test_the_cleanup_waits_while_an_agent_still_works_in_a_volume_and_runs_again_later(): void
    {
        $actor = $this->actor();

        [$deletedId, $volume, $docker] = $this->deletedProjectWithCopy();
        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0]->agentDriver();
        $tokenHash = DriverRun::hashOf(Str::random());

        $this->dispatch(
            new CreateDriverRunCommand(
                $actor->actorId(),
                '1',
                $tokenHash,
                driver: $driver,
                workingFolder: new Some($volume),
            ),
        );

        $this->runJob($deletedId);

        $this->assertSame([], $docker->removedVolumes);
        $this->assertFalse(ProjectLeftover::query()->findOrFail($deletedId)->is_cleaned);
    }

    /**
     * A project with a separate copy, deleted by a user who agreed to lose the copy's work; its cleanup held back.
     *
     * @return array{0: string, 1: string, 2: SeenDocker}
     */
    private function deletedProjectWithCopy(): array
    {
        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->output = 'fingerprint of-nothing';

        Bus::fake([RemoveProjectLeftover::class]);

        $agreed = StorageContentsData::combined(
            [StorageContentsData::fromPrinted('fingerprint of-nothing')],
        )->fingerprint;

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new($agreed)));

        return [$deleted->id, $copy->location, $docker];
    }

    /**
     * Runs the cleanup of the deleted project.
     */
    private function runJob(string $deletedId): void
    {
        new RemoveProjectLeftover($deletedId)->handle($this->app->make(CommandBus::class));
    }
}

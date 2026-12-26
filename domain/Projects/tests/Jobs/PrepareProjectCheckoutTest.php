<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\MountSource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ProjectLineReader;
use Domain\Projects\Support\WorktreeLayout;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[Tests(PrepareProjectCheckout::class)]
final class PrepareProjectCheckoutTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsLinks;
    use SeedsStorage;

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    public function test_a_separate_copy_is_cloned_into_its_volume_on_a_new_branch_and_confirmed(): void
    {
        $actorId = $this->actor()->actorId();
        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::SeparateCopy);
        $branch = $this->branchOf($project, $actorId);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch {$branch}\n");

        $this->runJob($project, $checkout);

        $copy = $docker->startedContainers[0];
        $storage = $project->getStorage($checkout->storage_id);

        $this->assertSame('copy', $copy->environment->valueOf('MODE')->get());
        $this->assertSame($branch, $copy->environment->valueOf('BRANCH')->get());
        $this->assertStringContainsString('copy AGENTS.md', $copy->environment->valueOf('PROJECT_GUIDES')->get());
        $this->assertSame('/projects/atlas', $copy->mounts[0]->source->get());
        $this->assertTrue($copy->mounts[0]->isReadOnly);
        $this->assertSame($storage->location, $copy->mounts[1]->source->get());
        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
        $this->assertSame($branch, $checkout->fresh()->branch->get());
        $this->assertSame(ProjectStorageStatus::Ready, $storage->fresh()->status);
    }

    public function test_a_worktree_is_added_beside_the_projects_repository_on_its_own_branch_and_checked(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::Worktree);
        $storage = $project->getStorage($checkout->storage_id);
        $branch = "journal/{$project->number}/{$storage->id}";
        $docker = $this->printing('commit '.self::COMMIT."\nbranch {$branch}\n");

        $this->runJob($project, $checkout);

        [$read, $added, $verified] = $docker->startedContainers;
        $folder = WorktreeLayout::folderOf($storage->id);

        $this->assertSame('read', $read->environment->valueOf('MODE')->get());
        $this->assertStringContainsString('copy CLAUDE.md', $added->environment->valueOf('PROJECT_GUIDES')->get());

        $this->assertSame(['worktree', $folder, $branch, self::COMMIT, WorktreeLayout::lockReasonOf($storage->id)], [
            $added->environment->valueOf('MODE')->get(),
            $added->environment->valueOf('SOURCE')->get(),
            $added->environment->valueOf('BRANCH')->get(),
            $added->environment->valueOf('BASE')->get(),
            $added->environment->valueOf('LOCK_REASON')->get(),
        ]);

        $expected = WorktreeLayout::mountsOf(
            MountSource::of('/projects/atlas'),
            $storage->location,
            $storage->id,
            false,
        );

        $this->assertEquals(
            $expected,
            $added->mounts,
        );

        $this->assertSame('verify', $verified->environment->valueOf('MODE')->get());
        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
        $this->assertSame($branch, $checkout->fresh()->branch->get());
    }

    public function test_a_worktree_of_the_repository_the_journal_keeps_starts_from_its_newest_commit(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkout = $this->asActor(
            $this->agentActor(),
            fn (): ProjectCheckout => $this->createCheckoutFor($project, FolderMode::Worktree),
        );

        $before = count($docker->startedContainers);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\n";

        $this->runJob($project, $checkout);

        [$read, $fetched, $newest, $added] = array_slice($docker->startedContainers, $before);

        $this->assertSame(['read', 'fetch', 'newest'], self::modesOf([$read, $fetched, $newest]));

        // Only the container that works in a repository of its own has the key, and there the project is only read.
        $this->assertTrue($fetched->environment->has('GIT_CONFIG_COUNT'));
        $this->assertTrue($fetched->mounts[0]->isReadOnly);
        $this->assertSame(['journal'], array_keys($fetched->hosts));
        $this->assertSame('https://github.com/octo-test/atlas.git', $fetched->environment->valueOf('REMOTE')->get());

        foreach ([$read, $newest, $added] as $inProject) {
            $this->assertFalse($inProject->environment->has('GIT_CONFIG_COUNT'));
            $this->assertSame([], $inProject->hosts);
        }

        $this->assertFalse($newest->mounts[0]->isReadOnly);
        $this->assertSame(self::COMMIT, $added->environment->valueOf('BASE')->get());
    }

    public function test_the_project_folder_the_journal_keeps_moves_to_its_newest_commit(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $before = count($docker->startedContainers);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\n";

        $this->runJob($project, $checkout);

        $started = array_slice($docker->startedContainers, $before);

        $this->assertSame(['read', 'fetch', 'forward', 'read'], self::modesOf($started));
        $this->assertFalse($started[2]->mounts[0]->isReadOnly);
        $this->assertSame(self::COMMIT, $checkout->fresh()->start_commit->get());
    }

    #[TestWith([FolderMode::Worktree])]
    #[TestWith([FolderMode::ProjectFolder])]
    public function test_an_agent_reads_that_newer_commits_may_be_missing_when_the_remote_was_not_read(
        FolderMode $mode,
    ): void {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkout = $this->createCheckoutFor($project, $mode);
        $lines = $this->app->make(ProjectLineReader::class);
        $expected = __('projects.prompts.remote_unread', ['name' => $project->name]);

        $this->assertNotContains($expected, $lines->linesFor($checkout->actor_id));

        $docker->output = "unread-remote\ncommit ".self::COMMIT."\nbranch version-6\n";

        $this->runJob($project, $checkout);

        $this->assertTrue($checkout->fresh()->is_remote_unread);
        $this->assertContains($expected, $lines->linesFor($checkout->actor_id));
    }

    public function test_a_worktree_that_is_not_the_one_asked_for_fails_closed(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::Worktree);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch main\n");

        $docker->containerExitCodes = [1 => 5];

        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->fresh()->status);

        $expected = ProjectRefused::checkoutNotPrepared()->getMessage();
        $actual = $project->getOperation($checkout->operation_id)->outcome->get();

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_folder_of_a_project_without_a_commit_is_ready_to_work_in(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);

        $this->printing("commit \nbranch main\n");
        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
        $this->assertTrue($checkout->fresh()->start_commit->isEmpty());
    }

    public function test_a_project_folder_of_the_user_is_only_read_and_confirmed(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch main\n");

        $this->runJob($project, $checkout);

        $this->assertSame(['read'], self::modesOf($docker->startedContainers));
        $this->assertSame(self::COMMIT, $checkout->fresh()->start_commit->get());

        // An agent starts only after this read, so nothing in the folder may hold it up for long.
        $this->assertLessThanOrEqual(120, max($docker->waitLimits));
    }

    public function test_a_folder_without_git_gives_no_separate_copy_and_says_why(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::SeparateCopy);
        $docker = $this->printing('');

        $docker->exitCode = 3;

        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->fresh()->status);
        $this->assertSame(StorageOperationStatus::Failed, $project->getOperation($checkout->operation_id)->status);

        $expected = ProjectRefused::noGit()->getMessage();
        $actual = $project->getOperation($checkout->operation_id)->outcome->get();

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_an_empty_repository_gives_no_separate_copy_and_says_why(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::SeparateCopy);
        $docker = $this->printing('');

        $docker->exitCode = 4;

        $this->runJob($project, $checkout);

        $expected = ProjectRefused::emptyRepository()->getMessage();
        $actual = $project->getOperation($checkout->operation_id)->outcome->get();

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_a_preparation_that_stopped_after_the_copy_only_confirms(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::SeparateCopy);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch journal/1/someone\n");

        $storage = $project->getStorage($checkout->storage_id);

        $docker->ensureVolume($storage->reservation($this->installation()));

        $this->stopAtStep($project->getOperation($checkout->operation_id), 1);

        $this->runJob($project, $checkout);

        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame('read', $docker->startedContainers[0]->environment->valueOf('MODE')->get());
        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
    }

    /**
     * A project whose repository the journal cloned from GitHub into a volume of its own.
     */
    private function clonedProject(): Project
    {
        $project = $this->linkedProject('https://github.com/octo-test/atlas.git');

        Queue::fake([PrepareProjectRepository::class]);

        $this->dispatch(new CloneProjectRepositoryCommand($project->id, CloneProjectRepositoryData::new('version-6')));

        $preparation = new PrepareProjectRepository($project->id, $project->allOperations()->sole()->id);

        $this->app->make(Dispatcher::class)->dispatchSync($preparation);

        return $project->fresh();
    }

    /**
     * What each container was started for.
     *
     * @param  list<ContainerStart>  $started
     * @return list<string>
     */
    private static function modesOf(array $started): array
    {
        return array_map(
            static fn (ContainerStart $container): string => $container->environment->valueOf('MODE')->get(),
            $started,
        );
    }

    /**
     * The acting actor's checkout of the project, waiting for its job.
     */
    private function createCheckoutFor(Project $project, FolderMode $mode): ProjectCheckout
    {
        $data = CreateProjectCheckoutData::new($mode);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return $project->getCheckout($created->id);
    }

    /**
     * The agents' Docker, whose containers print the report.
     */
    private function printing(string $report): SeenDocker
    {
        $docker = $this->agentsDocker();

        $docker->output = $report;

        return $docker;
    }

    /**
     * Runs the job of the checkout's operation.
     */
    private function runJob(Project $project, ProjectCheckout $checkout): void
    {
        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $this->app->call($job->handle(...));
    }

    /**
     * The branch a separate copy of the actor gets.
     */
    private function branchOf(Project $project, string $actorId): string
    {
        $name = $this->app->make(ActorNameReader::class)->namesOf([$actorId])[$actorId];

        return implode('/', ['journal', $project->number, Str::slug($name)]);
    }

    /**
     * Leaves the work at the step, as a worker that stopped there.
     */
    #[WritesRecords('work a crashed worker left halfway; no command stops work at a step')]
    private function stopAtStep(StorageOperation $operation, int $step): void
    {
        $operation->forceFill(['progress' => $step])->save();
    }
}

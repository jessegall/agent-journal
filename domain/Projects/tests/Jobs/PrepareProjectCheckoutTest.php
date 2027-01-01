<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Queue\Enums\WorkerLine;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\RestartProjectCheckout\RestartProjectCheckoutCommand;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\MeasureAgentCopy;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\WorktreeMeasurement;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\ProjectLineReader;
use Domain\Projects\Support\WorktreeLayout;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\RunsCheckoutScripts;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsManyReaders;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareProjectCheckout::class)]
final class PrepareProjectCheckoutTest extends EngineTestCase
{
    use PreparesCheckouts;
    use SeedsAccounts;
    use SeedsLinks;
    use SeedsManyReaders;
    use SeedsStorage;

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
        $docker = $this->printing('commit '.self::COMMIT."\nbranch {$branch}\nsize 4096\n");

        $this->runJob($project, $checkout);

        // The room it takes is known from its making, so nothing measures it today.
        Bus::fake([MeasureAgentCopy::class]);
        $this->app->call([new WorktreeMeasurement(), 'handle']);
        Bus::assertNotDispatched(MeasureAgentCopy::class);

        [$read, $added] = $docker->startedContainers;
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

        $cleanCopies = $this->installation()->cleanCopiesOf($checkout->source_id)->name();

        $this->assertEquals([...$expected, Mount::writable($cleanCopies, '/clean')], $added->mounts);
        $this->assertSame('/clean', $added->environment->valueOf('CLEAN')->get());

        $this->assertCount(2, $docker->startedContainers);
        $this->assertSame($checkout->fresh()->settingsId(), $added->environment->valueOf('CHECKOUT')->get());
        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
        $this->assertSame($branch, $checkout->fresh()->branch->get());
    }

    #[TestWith([FolderMode::Worktree])]
    #[TestWith([FolderMode::SeparateCopy])]
    public function test_a_new_copy_takes_the_extra_files_from_the_folder_of_the_project(FolderMode $mode): void
    {
        $this->actor();

        $project = $this->readyProject();
        $data = ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['.env', 'certs/local.pem']]);

        $this->dispatch(new ChangeProjectCopyCommand($project->id, $data));

        $checkout = $this->createCheckoutFor($project->fresh(), $mode);
        $storage = $project->getStorage($checkout->storage_id);
        $branch = "journal/{$project->number}/{$storage->id}";
        $docker = $this->printing('commit '.self::COMMIT."\nbranch {$branch}\nsize 4096\n");

        $this->runJob($project->fresh(), $checkout);

        $made = array_values(array_filter(
            $docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->environment->valueOf('EXTRA_FILES')->isDefined(),
        ));

        $this->assertCount(1, $made);
        $this->assertSame(".env\ncerts/local.pem", $made[0]->environment->valueOf('EXTRA_FILES')->get());

        if ($mode === FolderMode::Worktree) {
            $this->assertEquals(MountSource::of('/projects/atlas')->readOnlyAt('/project-files'), array_last($made[0]->mounts));
            $this->assertSame('/project-files', $made[0]->environment->valueOf('EXTRA_FOLDER')->get());
        }
    }

    public function test_a_new_copy_is_made_beside_more_open_checkouts_than_one_query_gives(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::Worktree);

        $this->fillWithReaders($checkout, QueryLimit::RECORD_LIMIT);

        $branch = "journal/{$project->number}/{$checkout->storage_id}";

        $this->printing('commit '.self::COMMIT."\nbranch {$branch}\nsize 4096\n");
        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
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

        $this->assertSame(['read', 'fetch', 'forward', 'settings'], self::modesOf($started));
        $this->assertFalse($started[2]->mounts[0]->isReadOnly);
        $this->assertSame(self::COMMIT, $checkout->fresh()->start_commit->get());
    }

    public function test_agents_that_start_together_move_the_project_folder_once(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $first = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $second = $this->createCheckoutFor($project, FolderMode::ProjectFolder);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\n";

        $this->runJob($project, $first);

        $before = count($docker->startedContainers);

        $this->runJob($project, $second);

        $this->assertSame(['settings'], self::modesOf(array_slice($docker->startedContainers, $before)));
        $this->assertSame(self::COMMIT, $second->fresh()->start_commit->get());
        $this->assertSame('version-6', $second->fresh()->branch->get());
    }

    public function test_agents_that_start_together_read_the_remote_once_and_each_start_one_container_for_a_copy(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkouts = [
            $this->createCheckoutFor($project, FolderMode::Worktree),
            $this->createCheckoutFor($project, FolderMode::Worktree),
            $this->createCheckoutFor($project, FolderMode::Worktree),
        ];

        $before = count($docker->startedContainers);

        $docker->output = 'commit '.self::COMMIT."\nbranch version-6\n";

        foreach ($checkouts as $checkout) {
            $this->runJob($project, $checkout);
        }

        $this->assertSame(
            ['read', 'fetch', 'newest', 'worktree', 'worktree', 'worktree'],
            self::modesOf(array_slice($docker->startedContainers, $before)),
        );
    }

    public function test_an_agent_waits_for_the_move_another_is_busy_with(): void
    {
        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Bus::fake([PrepareProjectCheckout::class]);

        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $key = "projects.moved-to-newest:{$checkout->storage_id}:writers";

        Cache::put("{$key}:reading", true, 60);

        Sleep::fake();

        Sleep::whenFakingSleep(static function () use ($key): void {
            Cache::put($key, [
                'commit' => self::COMMIT,
                'branch' => 'version-6',
                'isRemoteUnread' => false,
                'hasSettings' => false,
            ], 60);

            Cache::forget("{$key}:reading");
        });

        $before = count($docker->startedContainers);

        $this->runJob($project, $checkout);

        $this->assertSame(['settings'], self::modesOf(array_slice($docker->startedContainers, $before)));
        $this->assertSame(self::COMMIT, $checkout->fresh()->start_commit->get());
        Sleep::assertSleptTimes(1);
    }

    public function test_the_job_of_a_reader_goes_ahead_of_the_copies_on_their_workers(): void
    {
        $reader = PrepareProjectCheckout::forReader('project', 'operation');
        $copy = new PrepareProjectCheckout('project', 'operation');

        $this->assertSame([WorkerLine::Copies->value, WorkerLine::AWAITED_QUEUE], [$reader->connection, $reader->queue]);
        $this->assertSame(WorkerLine::Copies->queues(), [$reader->queue, $copy->queue]);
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

        $docker->containerExitCodes = [
            1 => 5,
            2 => 5,
            3 => 5,
        ];

        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->fresh()->status);

        $expected = ProjectRefused::checkoutNotPrepared()->getMessage();
        $actual = $project->getOperation($checkout->operation_id)->outcome->get();

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_a_worktree_git_could_not_add_at_that_moment_is_added_again_and_the_log_says_what_git_said(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::Worktree);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch main\n");
        $log = Log::spy();

        $docker->containerExitCodes = [1 => 128];
        $docker->errors = 'fatal: could not lock config file';

        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);

        $log->shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $data): bool => $data['mode'] === 'worktree'
                && $data['agent'] === $checkout->actor_id
                && $data['exitCode'] === 128
                && str_contains($data['printed'], 'could not lock'),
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

    public function test_a_project_folder_of_the_user_stays_on_its_commit_and_gets_settings_for_the_agent(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $checkout = $this->createCheckoutFor($project, FolderMode::ProjectFolder);
        $docker = $this->printing('commit '.self::COMMIT."\nbranch main\n");

        $this->runJob($project, $checkout);

        $this->assertSame(['read', 'settings'], self::modesOf($docker->startedContainers));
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

    public function test_try_again_after_a_refusal_for_no_commit_makes_the_copy_of_a_kept_repository(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->clonedProject();

        Queue::fake([PrepareProjectCheckout::class]);

        $checkout = $this->createCheckoutFor($project, FolderMode::SeparateCopy);

        $docker->output = '';
        $docker->exitCode = 4;

        $this->runJob($project, $checkout);

        $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->fresh()->status);

        $root = sys_get_temp_dir().'/try-again-'.Str::random(8);
        $containers = new RunsCheckoutScripts($root);

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $this->app->forgetScopedInstances();
        $this->app->instance(DockerService::class, $docker);

        $this->dispatch(new RestartProjectCheckoutCommand($project->id, $checkout->id));
        $this->runJob($project->fresh(), $checkout->fresh());

        $source = $containers->folderOf($project->getStorage($checkout->source_id)->location);
        $commits = Process::path($source)->run(['git', 'rev-list', '--all', '--count'])->output();

        File::deleteDirectory($root);

        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
        $this->assertSame("1\n", $commits);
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

        $this->assertSame(['read', 'settings'], self::modesOf($docker->startedContainers));
        $this->assertSame(ProjectCheckoutStatus::Ready, $checkout->fresh()->status);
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

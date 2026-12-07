<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Machinery;

use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\RoutineRunner;
use App\Docker\Dtos\ContainerStart;
use App\Projects\Project\Routines\Jobs\WatchProjectCommand;
use App\Projects\Project\Routines\ProjectCloneRoutine;
use App\Projects\Project\Routines\ProjectCommandService;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Domain\Integrations\Commands\CancelGithubClone\CancelGithubCloneCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Support\GithubCloneAccess;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Docker\AgentContainerRecording;
use Tests\Support\Docker\ContainerInventoryRecording;
use Tests\Support\Entries\Attributes\TestsMachinery;

#[TestsMachinery(ProjectCloneRoutine::class)]
final class ProjectCloneRoutineTest extends TestCase
{
    use CommitsHookRecords;

    private const string RECORDED_OPERATION = '01J00000000000000000000001';

    private const string RECORDED_COMMIT = '097935aef2db86b44a2d7a0e0cfe7a02b38c8d22';

    private const string EXPORT = 'clone-shop';

    protected const array TABLES = [
        'github_imports',
        'workflows',
        'workflow_history',
        'routine_updates',
        'routine_attempts',
        'routine_command_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::Temporary);
        config([
            'routines.enabled' => true,
            'project-exports.manager_seconds' => 5,
            'journal.docker.installation_id' => AgentContainerRecording::INSTALLATION,
            'journal.docker.daemon_id' => AgentContainerRecording::DAEMON,
        ]);

        Queue::fake();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_a_clone_restarted_at_its_deadline_delivers_one_receipt_and_cleans_only_its_container(): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        CarbonImmutable::setTestNow($now);
        $import = $this->beginClone();
        $run = $import->clone_run_id;
        $this->assertNotNull($run);
        $interrupted = false;
        $recording = new AgentContainerRecording(
            beforeStart: function () use (&$interrupted): void {
                if (! $interrupted) {
                    $interrupted = true;

                    throw new SlotInterrupted();
                }
            },
            logRecording: fn () => $this->recordedLog('clone', $import->id),
        );

        $foreign = new AgentContainerRecording(containerId: 'foreign-container');
        $foreign->existing(new ContainerStart('journal-project-manager', 'foreign-project', []));
        new ContainerInventoryRecording([$recording, $foreign])->install();

        $job = new CloneGithubRepository($import->id);
        $this->app->call([$job, 'handle']);
        $this->assertSame(GithubImportStatus::Cloning, $import->refresh()->status);
        $this->assertThrows(fn () => $this->resume($run), SlotInterrupted::class);
        $this->assertSame(1, $recording->starts);

        CarbonImmutable::setTestNow($now->addSeconds(5));
        $this->resume($run);
        $this->app->call([$job, 'handle']);
        $this->app->call([$job, 'handle']);

        $this->assertSame(GithubImportStatus::Cloned, $import->refresh()->status);
        $this->assertSame(1, $recording->starts);
        $this->assertSame(1, $recording->stops);
        $this->assertSame(1, $recording->removals);
        $this->assertSame(0, $foreign->removals);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Completed->value]);
        $receipt = $this->app->make(ProjectCommandService::class)->cloneResult($import->id, $run);
        $this->assertSame(self::RECORDED_COMMIT, $receipt->commit);
    }

    public function test_cancellation_wakes_the_observer_and_prevents_a_late_success_from_settling_the_import(): void
    {
        $import = $this->beginClone();
        $run = $import->clone_run_id;
        $this->assertNotNull($run);

        $recording = new AgentContainerRecording(logRecording: fn () => $this->recordedLog('clone', $import->id));
        $recording->install();
        $this->resume($run);
        $this->assertDatabaseHas('workflows', ['id' => $run, 'status' => RoutineStatus::Waiting->value]);

        $watch = new WatchProjectCommand($run);
        $this->app->call([$watch, 'handle']);
        $this->resume($run);
        $this->assertSame(100, $import->refresh()->progress_percent);

        $this->journal->asOwner(new CancelGithubCloneCommand($import->id));
        $this->app->call([$watch, 'handle']);
        $this->resume($run);
        $this->app->call([new CloneGithubRepository($import->id), 'handle']);

        $this->assertSame(GithubImportStatus::Cancelled, $import->refresh()->status);
        $this->assertNull($import->credential_digest);
        $this->assertSame(1, $recording->stops);
        $this->assertSame(1, $recording->removals);
    }

    public function test_git_observation_releases_the_worker_then_returns_the_same_receipt_after_cleanup(): void
    {
        $this->journal->exportFolders([self::EXPORT => '/srv/journal/project-checkouts/clone-shop']);
        $folder = $this->journal->readyFolder(self::EXPORT, 'Git export');
        $commands = $this->app->make(ProjectCommandService::class);
        $parent = (string) Str::ulid();
        $operation = '';
        $recording = new AgentContainerRecording(
            afterCreate: function ($request) use (&$operation): void {
                $operation = $request->data()['Cmd'][1];
            },
            logRecording: function () use (&$operation): string {
                return $this->recordedLog('git', $operation);
            },
        );
        $recording->install();

        $this->assertThrows(fn () => $commands->observeGit($folder, $parent), RoutineActionWaiting::class);
        $job = Queue::pushed(ResumeRoutine::class)->first();
        $this->assertInstanceOf(ResumeRoutine::class, $job);
        $this->resume($job->runId);
        $recording->exitCleanly();
        $this->app->call([new WatchProjectCommand($job->runId), 'handle']);
        $this->resume($job->runId);

        $receipt = $commands->observeGit($folder, $parent);
        $this->assertSame(self::RECORDED_COMMIT, $receipt->commit);
        $this->assertSame('refs/heads/main', $receipt->branch);
        $this->assertSame($receipt->toArray(), $commands->observeGit($folder, $parent)->toArray());
        $this->assertSame(1, $recording->removals);
    }

    private function beginClone(): GithubImport
    {
        $fixtures = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class);
        $import = $fixtures->githubAccount('Owner')->githubImport('Owner');
        $this->journal->exportFolders([$import->export_id => '/srv/journal/project-checkouts/clone-shop']);
        $generation = (string) Str::ulid();
        $access = $this->app->make(GithubCloneAccess::class);
        $digest = $access->digest($import->id, $generation);
        $command = new StartGithubCloneCommand($import->id, $digest, $generation);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'repository clone', $command);

        return $import->refresh();
    }

    private function recordedLog(string $recording, string $operation): string
    {
        $log = File::get(base_path("tests/Fixtures/Docker/project-routine/{$recording}.log"));

        return str_replace(self::RECORDED_OPERATION, $operation, $log);
    }

    private function resume(string $run): void
    {
        $this->app->make(RoutineRunner::class)->resume($run);
    }
}

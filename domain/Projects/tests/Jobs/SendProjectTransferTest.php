<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Projects\Commands\ApplyProjectTransfer\ApplyProjectTransferCommand;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Jobs\SendFirstProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Tests\Support\BreaksGitLog;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendProjectTransfer::class)]
final class SendProjectTransferTest extends EngineTestCase
{
    use BreaksGitLog;
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    private const string SERVER_LIST = "head\tnone\nfile\ttracked\t100644\tbbbb\t2\tREADME";

    /**
     * The same files as the server's list, as the preview prints them beside those of the machine's commit.
     */
    private const string PREVIEWED_LIST = self::SERVER_LIST."\nbase\t100644\taaaa\tREADME";

    private const string APPLY_SCRIPT = 'domain/Projects/resources/file-transfer/transfer.sh';

    private const string HISTORY_FOLDERS_SCRIPT = 'domain/Projects/tests/Support/scripts/history-folders.sh';

    /**
     * A branch of the machine's from an earlier transfer.
     */
    private const string PREVIOUS_BRANCH = 'refs/remotes/machine/earlier';

    public function test_the_chosen_files_arrive_in_a_copy_that_the_project_then_uses(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $before = $project->checkoutSource();
        $transfer = $this->sendingTransferOf($project);

        $this->runSend($project, $transfer, ['', '', self::SERVER_LIST, '', self::MACHINE_LIST]);

        $stored = $project->fresh();
        $sent = $stored->getTransfer($transfer->id);
        $operation = $stored->getOperation($sent->operation_id->get());
        $copy = $stored->getStorage($operation->storage_id);

        $this->assertSame(ProjectTransferStatus::Completed, $sent->status, $operation->outcome->getOrElse(''));
        $this->assertSame($copy->id, $stored->checkoutSource()->id);
        $this->assertTrue($stored->hasStorage($before->id));
    }

    public function test_files_previewed_against_a_commit_of_the_machine_arrive(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->sendingTransferOf($project, serverList: self::PREVIEWED_LIST);

        $this->runSend($project, $transfer, ['', '', self::SERVER_LIST, '', self::MACHINE_LIST]);

        $this->assertSame(ProjectTransferStatus::Completed, $project->fresh()->getTransfer($transfer->id)->status);
    }

    public function test_files_sent_into_a_separate_copy_leave_the_project_files_as_they_were(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $before = $project->checkoutSource();
        $transfer = $this->sendingTransferOf($project, true);

        $this->runSend($project, $transfer, ['', '', self::SERVER_LIST, '', self::MACHINE_LIST]);

        $stored = $project->fresh();
        $copy = $stored->getStorage($stored->getOperation($transfer->operation_id->get())->storage_id);

        $this->assertSame(ProjectTransferStatus::Completed, $stored->getTransfer($transfer->id)->status);
        $this->assertSame($before->id, $stored->checkoutSource()->id);
        $this->assertTrue($copy->isSwitchable());
    }

    public function test_journal_files_that_changed_since_the_preview_keep_the_current_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $before = $project->checkoutSource();
        $transfer = $this->sendingTransferOf($project);

        $this->runSend($project, $transfer, ['', '', "head\tnone\nfile\ttracked\t100644\tcccc\t2\tREADME"]);

        $stored = $project->fresh();

        $this->assertSame(ProjectTransferStatus::Failed, $stored->getTransfer($transfer->id)->status);
        $this->assertSame($before->id, $stored->checkoutSource()->id);
    }

    public function test_the_first_files_of_a_project_without_files_on_the_journal_make_its_volume(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');
        $transfer = $this->sendingTransferOf($project);
        $operation = $project->fresh()->getOperation($transfer->operation_id->get());

        $this->assertSame(StorageOperationType::FirstTransfer, $operation->type);
        $this->assertTrue($operation->source_id->isEmpty());

        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $docker->containerOutputs = [
            ...array_fill(0, count($docker->startedContainers), ''),
            '',
            '',
            self::MACHINE_LIST,
        ];

        $job = new SendFirstProjectTransfer($project->id, $operation->id);

        $this->app->call($job->handle(...));

        $stored = $project->fresh();

        $clones = array_filter(
            $docker->startedContainers,
            static fn (
                ContainerStart $start,
            ): bool => ($start->environment->valueOf('MODE')->getOrElse('')) === 'clone',
        );

        $this->assertSame(ProjectTransferStatus::Completed, $stored->getTransfer($transfer->id)->status);
        $this->assertSame($operation->storage_id, $stored->checkoutSource()->id);
        $this->assertCount(1, $clones);
    }

    public function test_the_clone_script_starts_an_empty_repository_without_a_remote(): void
    {
        $root = sys_get_temp_dir().'/clone-'.Str::random(8);

        File::ensureDirectoryExists($root);

        $environment = [
            'MODE' => 'clone',
            'TARGET' => $root,
            'REMOTE' => '',
            'COMMIT' => '',
        ];

        Process::env($environment)->run(['sh', base_path(self::APPLY_SCRIPT)])->throw();

        $branch = Process::path($root)->run(['git', 'branch', '--show-current'])->output();
        $copy = Process::path($root)->run(['git', 'worktree', 'add', '-q', "{$root}-copy", '-b', 'builder']);

        File::deleteDirectory($root);
        File::deleteDirectory("{$root}-copy");

        $this->assertSame('main', trim($branch));
        $this->assertTrue($copy->successful(), $copy->errorOutput());
    }

    public function test_history_from_a_machine_takes_the_place_of_a_first_commit_without_files(): void
    {
        $root = sys_get_temp_dir().'/clone-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), "{$root}/origin"])->throw();
        File::ensureDirectoryExists("{$root}/target");

        $transfer = ['sh', base_path(self::APPLY_SCRIPT)];

        Process::env(['MODE' => 'clone', 'TARGET' => "{$root}/target", 'REMOTE' => ''])->run($transfer)->throw();

        Process::env([
            'MODE' => 'history',
            'TARGET' => "{$root}/target",
            'BUNDLE' => "{$root}/origin/history.bundle",
        ])->run($transfer)->throw();

        $taken = Process::path("{$root}/target")->run(['git', 'log', '--format=%s'])->output();

        File::deleteDirectory($root);

        $this->assertSame("second\nfirst\n", $taken);
    }

    public function test_a_push_from_a_clone_agents_may_not_push_from_goes_nowhere(): void
    {
        $root = sys_get_temp_dir().'/clone-'.Str::random(8);
        $origin = "{$root}/origin";
        $target = "{$root}/target";

        File::ensureDirectoryExists($target);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $origin])->throw();

        $git = Process::env([
            'MODE' => 'clone',
            'TARGET' => $target,
            'REMOTE' => "{$origin}/machine",
            'WITHOUT_PUSH' => 'yes',
        ]);

        // The script clones over HTTPS only; here it clones from a folder.
        $script = str_replace('echo https', 'echo file', File::get(base_path(self::APPLY_SCRIPT)));

        File::copy(base_path('domain/Projects/resources/file-transfer/private-paths.sh'), "{$root}/private-paths.sh");
        File::copyDirectory(base_path('domain/Projects/resources/file-transfer/lib'), "{$root}/lib");

        File::put("{$root}/transfer.sh", $script);

        $git->run(['sh', "{$root}/transfer.sh"])->throw();

        $push = Process::path($target)->run(['git', 'push', 'origin', 'HEAD']);
        $fetch = Process::path($target)->run(['git', 'fetch', 'origin']);

        File::deleteDirectory($root);

        $this->assertFalse($push->successful());
        $this->assertTrue($fetch->successful(), $fetch->errorOutput());
    }

    public function test_the_history_script_moves_the_branch_to_the_machines_commits(): void
    {
        $root = sys_get_temp_dir().'/history-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root])->throw();

        $machineHead = Process::path("{$root}/machine")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        Process::env($this->historyEnvironment($root))->run(['sh', base_path(self::APPLY_SCRIPT)])->throw();

        $targetHead = Process::path("{$root}/target")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        File::deleteDirectory($root);

        $this->assertSame($machineHead, $targetHead);
    }

    public function test_a_history_that_once_held_a_private_file_is_refused_and_leaves_nothing(): void
    {
        $root = sys_get_temp_dir().'/history-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root, 'private'])->throw();

        $before = Process::path("{$root}/target")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();
        $result = Process::env($this->historyEnvironment($root))->run(['sh', base_path(self::APPLY_SCRIPT)]);
        $after = Process::path("{$root}/target")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        $machineRefs = Process::path("{$root}/target")->run([
            'git',
            'for-each-ref',
            'refs/remotes/machine',
        ])->throw()->output();

        File::deleteDirectory($root);

        $this->assertFalse($result->successful());
        $this->assertSame($before, $after);
        $this->assertSame('', $machineRefs);
    }

    public function test_a_refused_history_leaves_the_machines_previous_branches(): void
    {
        $root = sys_get_temp_dir().'/history-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root, 'private'])->throw();

        Process::path("{$root}/target")->run(['git', 'update-ref', self::PREVIOUS_BRANCH, 'HEAD'])->throw();

        $result = Process::env($this->historyEnvironment($root))->run(['sh', base_path(self::APPLY_SCRIPT)]);

        $machineRefs = Process::path("{$root}/target")->run([
            'git',
            'for-each-ref',
            '--format=%(refname)',
            'refs/remotes/machine',
        ])->throw()->output();

        File::deleteDirectory($root);

        $this->assertFalse($result->successful());
        $this->assertSame(self::PREVIOUS_BRANCH, trim($machineRefs));
    }

    public function test_a_history_with_a_file_no_driver_names_private_arrives(): void
    {
        $root = sys_get_temp_dir().'/history-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root, 'private'])->throw();

        $environment = [
            ...$this->historyEnvironment($root),
            'PRIVATE_FILES' => '',
        ];

        $result = Process::env($environment)->run(['sh', base_path(self::APPLY_SCRIPT)]);

        File::deleteDirectory($root);

        $this->assertTrue($result->successful(), $result->output());
    }

    public function test_a_history_git_cannot_read_is_refused_and_leaves_nothing(): void
    {
        $root = sys_get_temp_dir().'/history-'.Str::random(8);

        Process::run(['sh', base_path(self::HISTORY_FOLDERS_SCRIPT), $root])->throw();

        $before = Process::path("{$root}/target")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        $environment = [...$this->historyEnvironment($root), ...self::gitWithoutLog($root)];

        $result = Process::env($environment)->run(['sh', base_path(self::APPLY_SCRIPT)]);
        $after = Process::path("{$root}/target")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        $machineRefs = Process::path("{$root}/target")->run([
            'git',
            'for-each-ref',
            'refs/remotes/machine',
            'refs/incoming',
        ])->throw()->output();

        File::deleteDirectory($root);

        $this->assertFalse($result->successful());
        $this->assertSame($before, $after);
        $this->assertSame('', $machineRefs);
    }

    public function test_the_history_is_fetched_only_after_its_yes(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->sendingTransferOf($project, false, true);

        $this->runSend($project, $transfer, ['', '', self::SERVER_LIST, '', '', self::MACHINE_LIST]);

        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $histories = array_filter(
            $docker->startedContainers,
            static fn (
                ContainerStart $start,
            ): bool => ($start->environment->valueOf('MODE')->getOrElse('')) === 'history',
        );

        $this->assertSame(ProjectTransferStatus::Completed, $project->fresh()->getTransfer($transfer->id)->status);
        $this->assertCount(1, $histories);
    }

    public function test_the_apply_script_writes_the_chosen_files_deletes_the_missing_and_refuses_a_path_not_chosen(): void
    {
        $root = sys_get_temp_dir().'/apply-'.Str::random(8);

        File::ensureDirectoryExists("{$root}/machine");
        File::ensureDirectoryExists("{$root}/target");

        File::put("{$root}/machine/README", "new\n");
        File::put("{$root}/target/README", "old\n");
        File::put("{$root}/target/gone.txt", "x\n");
        File::put("{$root}/target/kept.txt", "k\n");
        File::put("{$root}/paths", "README\ngone.txt\n");

        Process::path("{$root}/machine")->run(['tar', '-cf', "{$root}/files.tar", 'README'])->throw();

        $environment = [
            'TARGET' => "{$root}/target",
            'ARCHIVE' => "{$root}/files.tar",
            'PATHS' => "{$root}/paths",
        ];

        Process::env($environment)->run(['sh', base_path(self::APPLY_SCRIPT)])->throw();

        $written = File::get("{$root}/target/README");
        $isDeleted = ! File::exists("{$root}/target/gone.txt");
        $kept = File::get("{$root}/target/kept.txt");

        File::put("{$root}/paths", "gone.txt\n");

        $refused = Process::env($environment)->run(['sh', base_path(self::APPLY_SCRIPT)]);

        File::deleteDirectory($root);

        $this->assertSame("new\n", $written);
        $this->assertTrue($isDeleted);
        $this->assertSame("k\n", $kept);
        $this->assertFalse($refused->successful());
    }

    /**
     * A transfer whose README the owner chose to send, into the project's files or a separate copy, its job not run yet.
     */
    private function sendingTransferOf(
        Project $project,
        bool $isSeparateCopy = false,
        bool $includesHistory = false,
        string $serverList = self::SERVER_LIST,
    ): ProjectTransfer {
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, $serverList);
        $digest = ListedFolder::fromPrinted(self::MACHINE_LIST)->digest;

        $data = ApplyProjectTransferData::new($digest, ['README'], $isSeparateCopy, $includesHistory);

        Bus::fake([SendProjectTransfer::class, SendFirstProjectTransfer::class]);

        $this->dispatch(new ApplyProjectTransferCommand($project->id, $transfer->id, $data));

        return $project->fresh()->getTransfer($transfer->id);
    }

    /**
     * Runs the send with each container of the agents' Docker printing the next output.
     *
     * @param  Project  $project
     * @param  ProjectTransfer  $transfer
     * @param  list<string>  $outputs
     * @return void
     */
    private function runSend(Project $project, ProjectTransfer $transfer, array $outputs): void
    {
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $startedOutputs = array_fill(0, count($docker->startedContainers), '');

        $docker->containerOutputs = [...$startedOutputs, ...$outputs];

        $job = new SendProjectTransfer($project->id, $transfer->operation_id->get());

        $this->app->call($job->handle(...));
    }

    /**
     * What the transfer script reads to fetch the machine's history, with the private file names of every driver.
     *
     * @param  string  $root
     * @return array<string, string>
     */
    private function historyEnvironment(string $root): array
    {
        $privateFiles = $this->app->make(AccountProviderRegistry::class)->privateFiles();

        return [
            'MODE' => 'history',
            'TARGET' => "{$root}/target",
            'BUNDLE' => "{$root}/history.bundle",
            'PRIVATE_FILES' => implode("\n", $privateFiles),
        ];
    }
}

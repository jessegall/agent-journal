<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Project\ProjectFolderService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The project manager makes an agent's linked worktree at the repository's machine path on its own branch, keeps it
 * with its changes, numbers a taken branch, refuses a plain folder or one in the way, removes only a clean one, and
 * reads a folder's Git commit and branch without changing it.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the project manager image; later runs reuse its cache.')]
final class ProjectWorktreeServiceTest extends DockerTestCase
{
    private const string MACHINE_PATH = '/home/owner/orchard';

    private const string TREE_PATH = '.journal/worktrees/environment-1/agent-1';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = '/tmp/journal-test-worktrees-'.Str::lower(Str::random(8));
        $this->asRoot("mkdir -p {$this->folder} && chown ".self::AGENT_USER.' '.$this->folder);
        // Preparing first builds the manager image the other steps of a test run in.
        $this->prepared();
    }

    protected function tearDown(): void
    {
        $this->asRoot("rm -rf {$this->folder}");

        parent::tearDown();
    }

    #[Test]
    public function a_worktree_is_made_once_on_its_branch_and_kept_with_its_changes(): void
    {
        $this->repository();

        $made = $this->worktree('journal/environment-1/agent-1');
        $this->inExport("echo draft > '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'");
        $again = $this->worktree('journal/environment-1/agent-1');
        $listed = $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' worktree list --porcelain');

        $this->assertSame([null, 'journal/environment-1/agent-1'], [$made->diagnostic, $made->branch]);
        $this->assertNotNull($made->baseCommit);
        $this->assertSame([null, $made->branch], [$again->diagnostic, $again->branch]);
        $this->assertStringContainsString(self::MACHINE_PATH.'/'.self::TREE_PATH, $listed);
        $this->assertStringContainsString('draft', $this->inExport("cat '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'"));
    }

    #[Test]
    public function a_new_checkout_starts_at_the_recorded_commit_after_the_folder_moved_on(): void
    {
        $this->repository();
        $recorded = $this->commitIn($this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' rev-parse HEAD'));
        $this->inExport('cd '.self::MACHINE_PATH.' && echo later > later.txt && git -c safe.directory=* add later.txt'
            .' && git -c safe.directory=* -c user.email=owner@example.com -c user.name=Owner commit -q -m later');

        $made = $this->worktree('journal/environment-1/agent-1', 'make', $recorded);
        $checkout = $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.'/'.self::TREE_PATH.' rev-parse HEAD');

        $this->assertSame([null, $recorded], [$made->diagnostic, $made->baseCommit]);
        $this->assertSame($recorded, $this->commitIn($checkout));
    }

    #[Test]
    public function a_checkout_on_another_branch_is_refused_and_kept(): void
    {
        $this->repository();
        $this->worktree('journal/environment-1/agent-1');
        $this->inExport("echo draft > '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'");

        $refused = $this->worktree('journal/environment-1/agent-2');

        $this->assertSame('worktree_on_another_branch', $refused->diagnostic);
        $this->assertStringContainsString('draft', $this->inExport("cat '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'"));
    }

    #[Test]
    public function an_unknown_action_touches_nothing(): void
    {
        $this->repository();

        $refused = $this->worktree('journal/environment-1/agent-1', 'rebuild');
        $listed = $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' worktree list --porcelain');

        $this->assertSame('unknown_operation', $refused->diagnostic);
        $this->assertStringNotContainsString(self::TREE_PATH, $listed);
    }

    #[Test]
    public function a_taken_branch_name_gets_a_number(): void
    {
        $this->repository();
        $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' branch journal/environment-1/agent-1');

        $made = $this->worktree('journal/environment-1/agent-1');

        $this->assertSame([null, 'journal/environment-1/agent-1-2'], [$made->diagnostic, $made->branch]);
    }

    #[Test]
    public function a_plain_folder_and_an_unknown_folder_in_the_way_are_refused(): void
    {
        $plain = $this->worktree('journal/environment-1/agent-1');
        $this->repository();
        $this->inExport("mkdir -p '".self::MACHINE_PATH.'/'.self::TREE_PATH."'");
        $blocked = $this->worktree('journal/environment-1/agent-1');

        $this->assertSame(['not_a_plain_git_checkout', 'unknown_folder_at_worktree_path'], [$plain->diagnostic, $blocked->diagnostic]);
    }

    #[Test]
    public function a_checkout_with_local_files_is_kept_and_a_clean_one_is_removed_with_its_branch(): void
    {
        $this->repository();
        $this->worktree('journal/environment-1/agent-1');
        $this->inExport("echo draft > '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'");

        $kept = $this->worktree('journal/environment-1/agent-1', 'remove');
        $this->inExport("rm '".self::MACHINE_PATH.'/'.self::TREE_PATH."/notes.txt'");
        $removed = $this->worktree('journal/environment-1/agent-1', 'remove');
        $branches = $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' branch --list');

        $this->assertSame([false, 'worktree_has_local_files'], [$kept->isRemoved, $kept->diagnostic]);
        $this->assertSame([true, null], [$removed->isRemoved, $removed->diagnostic]);
        $this->assertStringContainsString('journal/environment-1/agent-1', $branches);
    }

    #[Test]
    public function the_git_of_a_folder_is_read_as_its_commit_and_branch_and_none_without_git(): void
    {
        $plain = $this->observed();
        $this->repository();
        $onBranch = $this->observed();
        $this->inExport('git -c safe.directory=* -C '.self::MACHINE_PATH.' checkout -q --detach');
        $detached = $this->observed();

        $this->assertSame([null, null, null], [$plain->commit, $plain->branch, $plain->diagnostic]);
        $this->assertSame(['refs/heads/main', null], [$onBranch->branch, $onBranch->diagnostic]);
        $this->assertSame(40, strlen((string) $onBranch->commit));
        $this->assertSame([$onBranch->commit, null], [$detached->commit, $detached->branch]);
    }

    #[Test]
    public function an_unborn_branch_has_its_branch_and_no_commit(): void
    {
        $this->inExport('git init -q -b main '.self::MACHINE_PATH);

        $unborn = $this->observed();

        $this->assertSame([null, 'refs/heads/main', null], [$unborn->commit, $unborn->branch, $unborn->diagnostic]);
    }

    private function observed(): GitObservationReceiptData
    {
        $command = [ProjectFolderService::PROJECT_SCRIPT_FOLDER.'/observe.php', 'operation-1', ''];

        return GitObservationReceiptData::from($this->managerReceipt($command));
    }

    private function worktree(string $branch, string $action = 'make', string ...$arguments): WorktreeReceiptData
    {
        $command = [
            ProjectFolderService::PROJECT_SCRIPT_FOLDER.'/worktree.php',
            $action,
            'folder-1',
            'operation-1',
            'tree-1',
            $branch,
            self::TREE_PATH,
            ...array_values($arguments),
        ];

        return WorktreeReceiptData::from($this->managerReceipt($command));
    }

    /**
     * Runs the project manager on the folder mounted at the target and gives the receipt line it printed.
     *
     * @param  list<string>  $command
     */
    private function managerReceipt(array $command, string $target = self::MACHINE_PATH): string
    {
        $this->app->make(ProjectFolderService::class)->buildProjectImage();

        $name = 'journal-project-manager-'.Str::lower(Str::random(8));
        $mount = new Mount($this->folder, $target, false);
        $start = new ContainerStart(ProjectFolderService::PROJECT_IMAGE, $name, $command, ['EXPORT_ROOT' => $target], mounts: [$mount]);
        $container = $this->startContainer($start);

        $this->docker()->waitForContainer($container->id, 120);
        $output = $this->docker()->containerLogs($container->id);
        $this->docker()->removeContainer($container->id);

        preg_match('/RECEIPT (\{.*\})/', $output, $line);

        return $line[1] ?? '';
    }

    /**
     * The commit a Git line printed, without the frame bytes Docker puts around a container's output.
     */
    private function commitIn(string $output): string
    {
        preg_match('/[0-9a-f]{40}/', $output, $commit);

        return $commit[0] ?? '';
    }

    /**
     * A repository with one commit in the exported folder.
     */
    private function repository(): void
    {
        $this->inExport('git init -q -b main '.self::MACHINE_PATH.' && cd '.self::MACHINE_PATH
            .' && echo hello > readme.txt && git add readme.txt'
            .' && git -c user.email=owner@example.com -c user.name=Owner commit -q -m first');
    }

    private function prepared(): void
    {
        $command = [ProjectFolderService::PROJECT_SCRIPT_FOLDER.'/prepare.php', 'prepare', 'folder-1', 'operation-0', '1'];

        $this->managerReceipt($command, '/export');
    }

    /**
     * Runs a shell line as the agents' user in the manager image, with the folder at its machine path.
     */
    private function inExport(string $line): string
    {
        $container = $this->startContainer(new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['-r', 'passthru('.var_export("HOME=/tmp {$line} 2>&1", true).');'],
            mounts: [new Mount($this->folder, self::MACHINE_PATH, false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);

        return $this->logsOf($container);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Docker\Values\ContainerStart;
use App\Docker\Values\Mount;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Enums\ProjectFolderOperationType;
use App\Projects\ProjectFolderService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The project manager makes an agent's linked worktree in an exported repository mounted at its machine path: a new
 * branch from the committed head that Git on the machine path lists, the same checkout with its changed files on the
 * next ask, a numbered branch when the name is taken, and a refusal for a plain folder or an unknown folder in the way.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the project manager image; later runs reuse its cache.')]
final class ProjectWorktreeManagerTest extends DockerTestCase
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
    public function a_worktree_is_made_once_on_its_own_branch_and_kept_with_its_changes(): void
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

    private function worktree(string $branch): WorktreeReceiptData
    {
        $command = [ProjectFolderService::MANAGER_FOLDER.'/worktree.php', 'folder-1', 'operation-1', 'tree-1', $branch, self::TREE_PATH];

        return $this->app->make(ProjectFolderService::class)
            ->runManager($command, $this->folder, self::MACHINE_PATH, 'operation-1', WorktreeReceiptData::class);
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
        $this->app->make(ProjectFolderService::class)
            ->run(ProjectFolderOperationType::Prepare, $this->folder, 'folder-1', 'operation-0', 1);
    }

    /**
     * Runs a shell line as the agents' user in the manager image, with the folder at its machine path.
     */
    private function inExport(string $line): string
    {
        $container = $this->docker()->startContainer(new ContainerStart(
            ProjectFolderService::MANAGER_IMAGE,
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['-r', 'passthru('.var_export("HOME=/tmp {$line} 2>&1", true).');'],
            mounts: [new Mount($this->folder, self::MACHINE_PATH, false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);

        return $this->logsOf($container);
    }

    private function asRoot(string $line): void
    {
        $container = $this->docker()->startContainer(new ContainerStart(
            'alpine:3.20',
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['sh', '-c', $line],
            mounts: [new Mount('/tmp', '/tmp', false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);
    }
}

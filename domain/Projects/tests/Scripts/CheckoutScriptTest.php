<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The checkout script for real on a repository in a temporary folder: a writer's worktree shares the project's
 * repository, and a worktree that is not the one asked for fails closed.
 */
#[ScriptTest('domain/Projects/resources/checkout/prepare.sh')]
final class CheckoutScriptTest extends EngineTestCase
{
    /**
     * The script.
     */
    private const string SCRIPT = 'domain/Projects/resources/checkout/prepare.sh';

    /**
     * The branch a worktree is asked for.
     */
    private const string BRANCH = 'journal/7/s1';

    /**
     * The words a worktree is locked with.
     */
    private const string LOCK_REASON = 'journal-worktree/s1';

    private string $root;

    private string $base;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/checkout-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/project");
        File::ensureDirectoryExists("{$this->root}/tree");

        $this->git(['init', '-q', '-b', 'main']);

        $this->commit('one');

        $this->base = trim($this->git(['rev-parse', 'HEAD'])->output());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_worktree_is_added_on_its_branch_which_the_project_sees(): void
    {
        $result = $this->runScript('worktree', self::LOCK_REASON);
        $branches = $this->git(['branch', '--list', self::BRANCH])->output();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertStringContainsString('branch '.self::BRANCH, $result->output());
        $this->assertStringContainsString(self::BRANCH, $branches);
    }

    public function test_a_worktree_gets_the_instructions_and_skills_for_agents_that_git_leaves_out(): void
    {
        File::put("{$this->root}/project/.git/info/exclude", "AGENTS.md\n/.claude\n/.agents\n/.codex\n");
        File::put("{$this->root}/project/AGENTS.md", "the guidelines\n");
        File::put("{$this->root}/project/NOTES.md", "the user's own work\n");
        File::ensureDirectoryExists("{$this->root}/project/.claude/skills/memory");
        File::put("{$this->root}/project/.claude/skills/memory/SKILL.md", "a skill\n");
        File::ensureDirectoryExists("{$this->root}/project/.claude/skills/journal-old");
        File::put("{$this->root}/project/.claude/skills/journal-old/SKILL.md", "an old journal skill\n");
        File::put("{$this->root}/project/.claude/settings.local.json", "{}\n");
        File::put("{$this->root}/project/.claude/settings.lock", "lock\n");
        File::ensureDirectoryExists("{$this->root}/project/.claude/worktrees/other");
        File::ensureDirectoryExists("{$this->root}/project/.agents/skills/journal-old");
        File::ensureDirectoryExists("{$this->root}/project/.codex");
        File::put("{$this->root}/project/.codex/config.toml", "codex guide\n");

        $this->runScript('worktree', self::LOCK_REASON)->throw();

        $this->assertSame("the guidelines\n", File::get("{$this->root}/tree/AGENTS.md"));
        $this->assertFileExists("{$this->root}/tree/.claude/skills/memory/SKILL.md");
        $this->assertFileDoesNotExist("{$this->root}/tree/.claude/settings.local.json");
        $this->assertFileDoesNotExist("{$this->root}/tree/.claude/settings.lock");
        $this->assertDirectoryDoesNotExist("{$this->root}/tree/.claude/worktrees");
        $this->assertFileDoesNotExist("{$this->root}/tree/.claude/skills/journal-old");
        $this->assertDirectoryDoesNotExist("{$this->root}/tree/.agents/skills/journal-old");
        $this->assertDirectoryExists("{$this->root}/project/.agents/skills/journal-old");
        $this->assertFileExists("{$this->root}/tree/.codex/config.toml");
        $this->assertFileDoesNotExist("{$this->root}/tree/NOTES.md");
    }

    public function test_a_separate_copy_starts_from_the_branch_the_project_stands_on(): void
    {
        $this->git(['checkout', '-q', '-b', 'version-6']);
        $this->commit('two');

        $commit = trim($this->git(['rev-parse', 'HEAD'])->output());
        $copy = "{$this->root}/copy";

        File::ensureDirectoryExists($copy);

        $result = Process::env([
            'MODE' => 'copy',
            'SOURCE' => "{$this->root}/project",
            'COPY' => $copy,
            'BRANCH' => self::BRANCH,
            'AGENT_OWNER' => '0:0',
        ])->run(['sh', base_path(self::SCRIPT)])->throw();

        $branches = Process::path($copy)->run(['git', 'branch', '--format=%(refname:short)'])->throw()->output();

        $this->assertNotSame($this->base, $commit);
        $this->assertStringContainsString("commit {$commit}\n", $result->output());
        $this->assertStringContainsString('branch '.self::BRANCH, $result->output());
        $this->assertSame([self::BRANCH, 'version-6'], explode("\n", trim($branches)));
    }

    public function test_a_worktree_locked_for_something_else_fails_closed(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $result = $this->runScript('verify', 'journal-worktree/other');

        $this->assertSame(5, $result->exitCode());
    }

    public function test_a_target_that_holds_files_gets_no_worktree(): void
    {
        File::put("{$this->root}/tree/notes.txt", "left\n");

        $result = $this->runScript('worktree', self::LOCK_REASON);

        $this->assertSame(5, $result->exitCode());
    }

    public function test_a_worktree_lists_only_its_own_files_as_what_would_be_lost(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $this->git(['branch', 'side']);

        File::put("{$this->root}/tree/draft.txt", "new\n");

        $contents = $this->runScript('contents', self::LOCK_REASON)->output();

        $this->assertStringContainsString('draft.txt', $contents);
        $this->assertStringNotContainsString('side', $contents);
    }

    public function test_a_removed_worktree_leaves_its_branch_and_a_second_removal_is_done(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $removed = $this->runScript('unregister', self::LOCK_REASON);
        $again = $this->runScript('unregister', self::LOCK_REASON);
        $worktrees = $this->git(['worktree', 'list', '--porcelain'])->output();

        $this->assertSame([0, 0], [$removed->exitCode(), $again->exitCode()]);
        $this->assertStringNotContainsString("{$this->root}/tree", $worktrees);
        $this->assertStringContainsString(self::BRANCH, $this->git(['branch', '--list', self::BRANCH])->output());
    }

    public function test_a_worktree_locked_for_something_else_is_not_removed(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $result = $this->runScript('unregister', 'journal-worktree/other');
        $worktrees = $this->git(['worktree', 'list', '--porcelain'])->output();

        $this->assertSame(5, $result->exitCode());
        $this->assertStringContainsString("{$this->root}/tree", $worktrees);
    }

    /**
     * The script in the mode, on the worktree folder of the temporary repository.
     */
    private function runScript(string $mode, string $lockReason): ProcessResult
    {
        $guides = [];

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $guides[] = File::get($provider->projectGuidesFile());
        }

        return Process::env([
            'MODE' => $mode,
            'COMMON' => "{$this->root}/project/.git",
            'SOURCE' => "{$this->root}/tree",
            'BASE' => $this->base,
            'BRANCH' => self::BRANCH,
            'LOCK_REASON' => $lockReason,
            'AGENT_OWNER' => '0:0',
            'PROJECT_GUIDES' => implode("\n", $guides),
        ])->run(['sh', base_path(self::SCRIPT)]);
    }

    public function test_a_program_the_settings_of_a_repository_name_never_runs_as_root(): void
    {
        $folder = "{$this->root}/project";

        File::put("{$folder}/file.txt", 'one');
        File::put("{$folder}/.gitattributes", '* filter=named');

        $this->git(['add', 'file.txt']);
        $this->git(['config', 'filter.named.clean', "sh -c 'id -u >> {$folder}/filter-ran; cat'"]);
        $this->git(['config', 'core.fsmonitor', "touch {$folder}/watcher-ran"]);

        File::put("{$folder}/file.txt", 'two');

        File::chmod($this->root, 0755);

        Process::run(['chown', '-R', '10001:10001', $folder])->throw();

        $script = "{$this->root}/prepare.sh";

        File::copy(base_path(self::SCRIPT), $script);
        File::copyDirectory(dirname(base_path(self::SCRIPT)).'/lib', "{$this->root}/lib");

        File::chmod($script, 0755);

        $result = Process::env([
            'MODE' => 'status',
            'SOURCE' => $folder,
            'AGENT_OWNER' => '10001:10001',
        ])->run([$script])->throw();

        $this->assertStringContainsString('changed file.txt', $result->output());

        $actual = array_values(array_unique(explode("\n", trim(File::get("{$folder}/filter-ran")))));

        $this->assertSame(
            ['10001'],
            $actual,
        );

        $this->assertFileDoesNotExist("{$folder}/watcher-ran");
    }

    /**
     * Makes an empty commit in the temporary project.
     */
    private function commit(string $message): void
    {
        $this->git([
            '-c',
            'user.email=a@example.com',
            '-c',
            'user.name=A',
            'commit',
            '-q',
            '--allow-empty',
            '-m',
            $message,
        ]);
    }

    /**
     * Git in the temporary project.
     *
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function git(array $arguments): ProcessResult
    {
        return Process::path("{$this->root}/project")->run(['git', ...$arguments])->throw();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The checkout script for real on a repository in a temporary folder: a writer's worktree shares the project's
 * repository, and a worktree that is not the one asked for fails closed.
 */
#[TestSubject('domain/Projects/resources/checkout/prepare.sh')]
final class CheckoutScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'domain/Projects/resources/checkout/prepare.sh';

    /**
     * The branch a worktree is asked for.
     */
    private const string BRANCH = 'journal/7/s1';

    /**
     * The words a worktree is locked with.
     */
    private const string LOCK_REASON = 'journal-worktree/s1';

    /**
     * Where the journal keeps the project.
     */
    private const string REMOTE = 'https://journal.example/project.git';

    /**
     * A made-up key.
     */
    private const string KEY = 'a-made-up-key';

    /**
     * Who makes the commits here.
     */
    private const array AUTHOR = ['-c', 'user.email=a@example.com', '-c', 'user.name=A'];

    /**
     * A cp that shares the blocks of files as far as its caller can see, so the test runs on every disk.
     */
    private const string SHARING_COPIER = <<<'SH'
        for word; do
            shift
            [ "$word" = --reflink=always ] || set -- "$@" "$word"
        done
        exec /bin/cp "$@"
        SH;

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

    public function test_the_third_worktree_of_a_commit_comes_from_a_clean_copy_and_git_reads_no_file_again(): void
    {
        $this->commitFile('plan.md', "one\n");

        $path = $this->pathWithCopier(self::SHARING_COPIER);

        $this->addWorktree('first', $path);

        $this->assertDirectoryDoesNotExist("{$this->root}/clean/{$this->base}/files");

        $this->addWorktree('second', $path);

        $clean = "{$this->root}/clean/{$this->base}";

        $this->assertSame("one\n", File::get("{$clean}/files/plan.md"));
        $this->assertFileDoesNotExist("{$clean}/files/.git");

        // A file no commit has says whose files the third one gets.
        File::put("{$clean}/files/from-the-clean-copy", '');

        $this->addWorktree('third', $path);

        $this->assertSame("one\n", File::get("{$this->root}/third/plan.md"));
        $this->assertFileExists("{$this->root}/third/from-the-clean-copy");
        $this->assertSame("?? from-the-clean-copy\n", $this->gitIn('third', ['status', '--porcelain']));
        $this->assertSame('', $this->gitIn('third', ['diff-files']));

        File::put("{$this->root}/third/plan.md", "two\n");

        $this->assertSame("one\n", File::get("{$clean}/files/plan.md"));
        $this->assertStringContainsString('plan.md', $this->gitIn('third', ['diff-files']));
    }

    public function test_where_the_disk_shares_no_blocks_git_writes_each_worktree_and_no_clean_copy_is_made(): void
    {
        $this->commitFile('plan.md', "one\n");

        $path = $this->pathWithCopier('case " $* " in *reflink*) exit 1 ;; esac; exec /bin/cp "$@"');

        foreach (['first', 'second', 'third'] as $name) {
            $this->addWorktree($name, $path);

            $this->assertSame("one\n", File::get("{$this->root}/{$name}/plan.md"));
        }

        $this->assertDirectoryDoesNotExist("{$this->root}/clean/{$this->base}/files");
    }

    public function test_a_worktree_that_broke_off_is_filled_again_and_one_with_work_is_left_alone(): void
    {
        $this->commitFile('plan.md', "one\n");

        $this->runScript('worktree', self::LOCK_REASON)->throw();

        $entry = trim($this->gitIn('tree', ['rev-parse', '--absolute-git-dir']));

        File::delete("{$entry}/index");
        File::put("{$this->root}/tree/plan.md", "work of the agent\n");

        $this->runScript('worktree', self::LOCK_REASON)->throw();

        $this->assertSame("work of the agent\n", File::get("{$this->root}/tree/plan.md"));

        File::put("{$entry}/journal-filling", '');

        $this->runScript('worktree', self::LOCK_REASON)->throw();

        $this->assertSame("one\n", File::get("{$this->root}/tree/plan.md"));
        $this->assertFileExists("{$entry}/index");
        $this->assertFileDoesNotExist("{$entry}/journal-filling");
    }

    public function test_the_clean_copies_used_last_stay_and_the_others_go(): void
    {
        $this->commitFile('plan.md', "one\n");

        $path = $this->pathWithCopier(self::SHARING_COPIER);

        foreach ([1, 2, 3, 4] as $day) {
            $this->cleanCopyUsedAt("used-{$day}", $day, ['index']);
        }

        $this->cleanCopyUsedAt('left-behind', 1, []);

        File::ensureDirectoryExists("{$this->root}/clean/first-of-its-commit");

        $this->addWorktree('first', $path);

        $names = array_map(basename(...), File::directories("{$this->root}/clean"));

        sort($names);

        $expected = [$this->base, 'first-of-its-commit', 'used-2', 'used-3', 'used-4'];

        sort($expected);

        $this->assertSame($expected, $names);
    }

    /**
     * Leaves a clean copy with these files that was last used on that day of January 2026.
     *
     * @param  string  $name
     * @param  int  $day
     * @param  list<string>  $files
     * @return void
     */
    private function cleanCopyUsedAt(string $name, int $day, array $files): void
    {
        $folder = "{$this->root}/clean/{$name}";

        File::ensureDirectoryExists($folder);

        foreach ($files as $file) {
            File::put("{$folder}/{$file}", '');
        }

        touch($folder, (int) mktime(12, 0, 0, 1, $day, 2026));
    }

    /**
     * Commits a file, which is what a worktree starts from after that.
     */
    private function commitFile(string $name, string $text): void
    {
        File::put("{$this->root}/project/{$name}", $text);

        $this->git(['add', $name]);
        $this->commit($name);

        $this->base = trim($this->git(['rev-parse', 'HEAD'])->output());
    }

    /**
     * The path of a script whose cp runs these lines, as only some disks can share the blocks of a file.
     */
    private function pathWithCopier(string $lines): string
    {
        File::ensureDirectoryExists("{$this->root}/bin");
        File::ensureDirectoryExists("{$this->root}/clean");
        File::put("{$this->root}/bin/cp", "#!/bin/sh\n{$lines}\n");
        File::chmod("{$this->root}/bin/cp", 0755);

        return "{$this->root}/bin:".getenv('PATH');
    }

    /**
     * Adds a worktree of that name on a branch of its own, with the clean copies beside it.
     */
    private function addWorktree(string $name, string $path): void
    {
        File::ensureDirectoryExists("{$this->root}/{$name}");

        $this->scriptProcess('worktree', self::LOCK_REASON, [
            'PATH' => $path,
            'SOURCE' => "{$this->root}/{$name}",
            'BRANCH' => "journal/7/{$name}",
            'CLEAN' => "{$this->root}/clean",
        ])->throw();
    }

    /**
     * What Git prints in the worktree with the settings an agent has there.
     *
     * @param  string  $name
     * @param  list<string>  $arguments
     * @return string
     */
    private function gitIn(string $name, array $arguments): string
    {
        $command = ['git', '-c', 'core.checkStat=minimal', ...$arguments];

        return Process::path("{$this->root}/{$name}")->run($command)->throw()->output();
    }

    public function test_git_never_looks_up_the_machine_to_write_down_who_made_the_branch(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $makers = $this->git(['log', '--walk-reflogs', '--format=%gn <%ge>', self::BRANCH])->output();

        $this->assertSame("Journal <journal@localhost>\n", $makers);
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

    public function test_a_folder_that_may_not_be_read_is_named_itself_without_an_error(): void
    {
        File::ensureDirectoryExists("{$this->root}/tree/closed", 0700);
        File::put("{$this->root}/tree/draft.txt", "new\n");

        // Root reads every folder, so the script runs as somebody else here.
        $result = $this->runScript('contents', self::LOCK_REASON, userId: 10001);

        $this->assertStringContainsString("new 0 closed/\n", $result->output());
        $this->assertStringContainsString("new 4 draft.txt\n", $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    public function test_a_removed_worktree_takes_its_merged_branch_and_a_second_removal_is_done(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        $removed = $this->runScript('unregister', self::LOCK_REASON);
        $again = $this->runScript('unregister', self::LOCK_REASON);
        $worktrees = $this->git(['worktree', 'list', '--porcelain'])->output();

        $this->assertSame([0, 0], [$removed->exitCode(), $again->exitCode()], $removed->errorOutput());
        $this->assertStringNotContainsString("{$this->root}/tree", $worktrees);
        $this->assertSame('', $this->git(['branch', '--list', self::BRANCH])->output());
    }

    public function test_a_worktree_says_what_only_it_holds_and_leaves_that_behind(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        File::put("{$this->root}/tree/two words.txt", 'work');
        Process::path("{$this->root}/tree")
            ->run(['git', ...self::AUTHOR, 'commit', '-q', '--allow-empty', '-m', 'Merged nowhere'])
            ->throw();

        $state = $this->runScript('unmerged', self::LOCK_REASON);

        $this->assertStringContainsString("loose two words.txt\n", $state->output(), $state->errorOutput());
        $this->assertMatchesRegularExpression('/^unmerged [0-9a-f]+ Merged nowhere$/m', $state->output());

        $this->runScript('unregister', self::LOCK_REASON)->throw();

        $changes = File::glob("{$this->root}/project/.git/journal-changes/*.patch");

        $this->assertStringContainsString('two words.txt', File::get($changes[0]));
        $this->assertStringContainsString(self::BRANCH, $this->git(['branch', '--list', self::BRANCH])->output());
    }

    public function test_a_worktree_that_starts_ahead_of_the_project_names_only_commits_of_its_own(): void
    {
        $newest = $this->remoteWithNewerCommit(self::REMOTE);

        $this->git(['fetch', '-q', "{$this->root}/remote", '+refs/heads/main:refs/remotes/origin/main']);
        $this->scriptProcess('worktree', self::LOCK_REASON, ['BASE' => $newest])->throw();

        $untouched = $this->scriptProcess('unmerged', self::LOCK_REASON, ['BASE' => $newest]);

        $this->assertStringNotContainsString('unmerged ', $untouched->output(), $untouched->errorOutput());

        File::put("{$this->root}/tree/notes.txt", 'work');
        $this->commitInTree('Work of its own');
        $this->git(['update-ref', 'refs/remotes/origin/'.self::BRANCH, self::BRANCH]);

        $worked = $this->scriptProcess('unmerged', self::LOCK_REASON, ['BASE' => $newest]);

        $this->assertMatchesRegularExpression('/^unmerged [0-9a-f]+ Work of its own$/', trim($worked->output()));
    }

    #[TestWith(["base\n"])]
    #[TestWith(["working\n"])]
    public function test_work_that_is_only_staged_is_named_and_stays_as_a_patch_beside_the_loose_files(string $working): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        File::put("{$this->root}/tree/notes.txt", "base\n");
        $this->commitInTree('Notes');
        File::put("{$this->root}/tree/notes.txt", "staged\n");
        Process::path("{$this->root}/tree")->run(['git', 'add', 'notes.txt'])->throw();
        File::put("{$this->root}/tree/notes.txt", $working);

        $state = $this->runScript('unmerged', self::LOCK_REASON);

        $this->assertStringContainsString("loose notes.txt\n", $state->output(), $state->errorOutput());

        $this->runScript('unregister', self::LOCK_REASON)->throw();

        $staged = File::glob("{$this->root}/project/.git/journal-changes/*-staged.patch");

        $this->assertStringContainsString("+staged\n", File::get($staged[0]));

        $loose = File::get(str_replace('-staged.patch', '.patch', $staged[0]));

        $this->assertSame($working === "working\n", str_contains($loose, "+working\n"));
    }

    public function test_a_worktree_that_goes_starts_no_program_the_repository_names(): void
    {
        $ran = "{$this->root}/ran";
        $named = "sh -c 'echo ran >> {$ran}; cat'";

        foreach ([
            'filter.named.clean' => $named,
            'filter.named.smudge' => $named,
            'filter.named.process' => $named,
            'filter.named.required' => 'true',
            'diff.external' => $named,
            'diff.named.command' => $named,
            'diff.named.textconv' => $named,
        ] as $name => $value) {
            $this->git(['config', $name, $value]);
        }

        File::put("{$this->root}/project/.git/info/attributes", "* filter=named diff=named\n");

        $this->runScript('worktree', self::LOCK_REASON)->throw();

        File::put("{$this->root}/tree/work.txt", "unsaved\n");

        $this->runScript('unmerged', self::LOCK_REASON)->throw();
        $this->runScript('unregister', self::LOCK_REASON)->throw();

        $changes = File::glob("{$this->root}/project/.git/journal-changes/*.patch");

        $this->assertFileDoesNotExist($ran);
        $this->assertStringContainsString("+unsaved\n", File::get($changes[0]));
    }

    public function test_the_room_a_worktree_takes_counts_what_git_ignores_too(): void
    {
        $this->runScript('worktree', self::LOCK_REASON);

        File::put("{$this->root}/tree/library", str_repeat('x', 2 * 1024 ** 2));
        File::put("{$this->root}/project/.git/info/exclude", "/library\n");

        $result = $this->runScript('size', self::LOCK_REASON);

        $this->assertMatchesRegularExpression('/^size \d+\n$/', $result->output(), $result->errorOutput());
        $this->assertGreaterThan(2 * 1024 ** 2, (int) substr($result->output(), strlen('size ')));
    }

    public function test_a_worktree_that_changed_since_its_owner_agreed_is_not_removed(): void
    {
        $this->runScript('worktree', self::LOCK_REASON)->throw();

        $agreed = $this->fingerprintOfTree();

        File::put("{$this->root}/tree/new.txt", 'work');

        $left = $this->runScript('left', self::LOCK_REASON)->throw()->output();
        $removed = $this->scriptProcess('unregister', self::LOCK_REASON, ['AGREED' => $agreed]);

        $this->assertStringStartsWith("loose new.txt\n", $left);
        $this->assertStringContainsString("\nfingerprint ".$this->fingerprintOfTree(), $left);
        $this->assertSame(6, $removed->exitCode());
        $this->assertStringContainsString(self::BRANCH, $this->git(['worktree', 'list'])->output());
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
     * Commits all the worktree holds under the subject.
     */
    private function commitInTree(string $subject): void
    {
        Process::path("{$this->root}/tree")->run(['git', 'add', '--all'])->throw();
        Process::path("{$this->root}/tree")->run(['git', ...self::AUTHOR, 'commit', '-q', '-m', $subject])->throw();
    }

    /**
     * The script in the mode, on the worktree folder of the temporary repository, run as the user the files belong to.
     *
     * @param  string  $mode
     * @param  string  $lockReason
     * @param  int  $userId
     */
    private function runScript(string $mode, string $lockReason, int $userId = 0): ProcessResult
    {
        $agreed = $mode === 'unregister' ? ['AGREED' => $this->fingerprintOfTree()] : [];

        return $this->scriptProcess($mode, $lockReason, $agreed, $userId);
    }

    /**
     * The fingerprint of all the worktree holds now.
     */
    private function fingerprintOfTree(): string
    {
        return trim(Str::after($this->scriptProcess('contents', self::LOCK_REASON, [])->output(), 'fingerprint '));
    }

    /**
     * The same, with these values in place of the usual ones.
     *
     * @param  string  $mode
     * @param  string  $lockReason
     * @param  array<string, string>  $values
     * @param  int  $userId
     * @return ProcessResult
     */
    private function scriptProcess(string $mode, string $lockReason, array $values, int $userId = 0): ProcessResult
    {
        $guides = [];

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $guides[] = File::get($provider->files()->projectGuidesFile());
        }

        return Process::env([
            'MODE' => $mode,
            'COMMON' => "{$this->root}/project/.git",
            'SOURCE' => "{$this->root}/tree",
            'BASE' => $this->base,
            'BRANCH' => self::BRANCH,
            'LOCK_REASON' => $lockReason,
            'AGENT_OWNER' => "{$userId}:0",
            'PROJECT_GUIDES' => implode("\n", $guides),
            'CHECKOUT' => 's1',
            'CHECKOUTS' => 's1',
            'IS_NEW' => 'yes',
            ...$values,
        ])->run(['setpriv', "--reuid={$userId}", '--clear-groups', 'sh', base_path(self::SCRIPT)]);
    }

    public function test_a_copy_starts_from_the_newest_commit_of_the_remote(): void
    {
        $newest = $this->remoteWithNewerCommit(self::REMOTE);

        $result = $this->newest();

        $this->assertStringContainsString("commit {$newest}\nbranch main\n", $result->output());
        $this->assertStringNotContainsString('unread-remote', $result->output());
        $this->assertSame($this->base, trim($this->git(['rev-parse', 'HEAD'])->output()));
    }

    public function test_nothing_in_the_folder_of_the_agents_sees_the_key_of_a_fetch(): void
    {
        $newest = $this->remoteWithNewerCommit(self::REMOTE);
        $seen = "{$this->root}/seen";
        $keep = "sh -c 'env >> {$seen}; cat'";

        File::put("{$this->root}/project/file.txt", "one\n");
        $this->git(['add', 'file.txt']);
        $this->commit('here');
        File::put("{$this->root}/project/.git/info/attributes", "* filter=kept\n");

        foreach ([
            'filter.kept.clean' => $keep,
            'filter.kept.smudge' => $keep,
            'credential.helper' => "!env >> {$seen}; :",
            'core.fsmonitor' => "sh -c 'env >> {$seen}'",
            'core.sshCommand' => "sh -c 'env >> {$seen}'",
            'uploadpack.packObjectsHook' => "sh -c 'env >> {$seen}; exec \"$@\"' sh",
            'http.http://journal:54700/.proxy' => 'http://127.0.0.1:9',
        ] as $name => $value) {
            $this->git(['config', $name, $value]);
        }

        foreach (['reference-transaction', 'post-merge', 'post-checkout', 'pre-auto-gc'] as $hook) {
            File::put("{$this->root}/project/.git/hooks/{$hook}", "#!/bin/sh\nenv >> {$seen}\n");
            File::chmod("{$this->root}/project/.git/hooks/{$hook}", 0755);
        }

        File::put("{$this->root}/project/file.txt", "two\n");

        $fetched = $this->fetch();

        $this->assertStringNotContainsString('unread-remote', $fetched->output());
        $this->assertFileExists("{$this->root}/new.bundle");
        $this->assertFileDoesNotExist($seen);

        $this->runWithBundle('newest');
        $this->runWithBundle('forward');

        $kept = trim($this->git(['rev-parse', 'refs/remotes/origin/main'])->output());

        $this->assertSame($newest, $kept);
        $this->assertFileDoesNotExist($seen);
    }

    public function test_a_fetch_reads_the_remote_it_is_given_and_not_the_one_in_the_folder(): void
    {
        $newest = $this->remoteWithNewerCommit('https://elsewhere.example/other.git');

        $this->assertStringContainsString("commit {$newest}\n", $this->newest()->output());
    }

    public function test_a_copy_starts_from_what_the_repository_has_when_its_remote_does_not_answer(): void
    {
        $fetched = $this->fetch('https://127.0.0.1:9/project.git');

        $this->assertTrue($fetched->successful(), $fetched->errorOutput());
        $this->assertStringContainsString("unread-remote\n", $fetched->output());
        $this->assertStringContainsString("commit {$this->base}\n", $this->runWithBundle('newest')->output());
    }

    public function test_a_remote_without_new_commits_leaves_nothing_to_take(): void
    {
        $this->remoteWithNewerCommit(self::REMOTE);
        $this->newest('forward');

        File::delete("{$this->root}/new.bundle");

        $this->assertSame('', $this->fetch()->output());
        $this->assertFileDoesNotExist("{$this->root}/new.bundle");
    }

    public function test_a_branch_of_the_folder_at_an_unknown_commit_does_not_stop_a_fetch(): void
    {
        $this->remoteWithNewerCommit(self::REMOTE);

        File::put("{$this->root}/project/.git/refs/heads/broken", str_repeat('1', 40)."\n");

        $this->assertStringNotContainsString('unread-remote', $this->fetch()->output());
        $this->assertFileExists("{$this->root}/new.bundle");
    }

    #[TestWith(['git "$@"', false])]
    #[TestWith([':', true])]
    public function test_a_remote_counts_as_unread_only_when_its_commit_is_not_there(
        string $before,
        bool $isUnread,
    ): void {
        $this->remoteWithNewerCommit(self::REMOTE);
        $this->fetch();

        $path = getenv('PATH');
        $executable = <<<SH
            #!/bin/sh
            PATH='{$path}'
            case " $* " in *' fetch '*) {$before}; exit 1 ;; esac
            exec git "$@"
            SH;

        File::ensureDirectoryExists("{$this->root}/bin");
        File::put("{$this->root}/bin/git", $executable);
        File::chmod("{$this->root}/bin/git", 0755);

        $result = $this->runWithBundle('newest', "{$this->root}/bin:{$path}");

        $this->assertSame($isUnread, str_contains($result->output(), 'unread-remote'));
    }

    public function test_commits_that_stand_only_here_go_before_those_of_the_remote(): void
    {
        $this->remoteWithNewerCommit(self::REMOTE);

        $this->commit('here');

        $here = trim($this->git(['rev-parse', 'HEAD'])->output());

        $this->assertStringContainsString("commit {$here}\n", $this->newest()->output());
    }

    public function test_the_folder_of_a_project_moves_to_the_newest_commit_with_its_files(): void
    {
        $newest = $this->remoteWithNewerCommit(self::REMOTE);

        $result = $this->newest('forward');

        $this->assertStringContainsString("commit {$newest}\nbranch main\n", $result->output());
        $this->assertSame($newest, trim($this->git(['rev-parse', 'HEAD'])->output()));
    }

    public function test_a_folder_with_work_of_its_own_stays_where_it_is(): void
    {
        $this->remoteWithNewerCommit(self::REMOTE);

        File::put("{$this->root}/project/work.txt", 'one');

        $this->git(['add', 'work.txt']);

        $changed = $this->newest('forward');

        $this->assertStringContainsString("commit {$this->base}\n", $changed->output());

        $this->commit('here');

        $here = trim($this->git(['rev-parse', 'HEAD'])->output());

        $this->assertStringContainsString("commit {$here}\n", $this->newest('forward')->output());
    }

    public function test_a_remote_that_is_no_web_address_is_not_read(): void
    {
        $this->remoteWithNewerCommit(self::REMOTE);

        $fetched = $this->fetch("{$this->root}/remote", base_path(self::SCRIPT));

        $this->assertStringContainsString("unread-remote\n", $fetched->output());
    }

    /**
     * Gives the project a remote at the address with one commit more, and gives that commit.
     */
    private function remoteWithNewerCommit(string $address): string
    {
        $remote = "{$this->root}/remote";

        $this->git(['clone', '-q', '.', $remote]);
        $this->git(['-C', $remote, ...self::AUTHOR, 'commit', '-q', '--allow-empty', '-m', 'two']);
        $this->git(['remote', 'add', 'origin', $address]);

        return trim($this->git(['-C', $remote, 'rev-parse', 'HEAD'])->output());
    }

    /**
     * What the script says of the newest commit of the project in the mode, once its remote was fetched.
     */
    private function newest(string $mode = 'newest'): ProcessResult
    {
        $this->fetch();

        return $this->runWithBundle($mode);
    }

    /**
     * Fetches the remote with settings that lead to a repository beside the project and hold a key. The script reads the
     * web alone; here it may read a folder too.
     */
    private function fetch(string $remote = self::REMOTE, string|null $script = null): ProcessResult
    {
        $folder = "{$this->root}/scripts";

        File::copyDirectory(dirname(base_path(self::SCRIPT)), $folder);

        $reading = File::get("{$folder}/fetch.sh");

        File::put("{$folder}/fetch.sh", str_replace('=https:http', '=https:http:file', $reading));
        File::chmod("{$folder}/fetch.sh", 0755);

        return Process::env([
            'MODE' => 'fetch',
            'SOURCE' => "{$this->root}/project",
            'REMOTE' => $remote,
            'BRANCH' => 'main',
            'KNOWN' => trim($this->git(['rev-parse', 'HEAD'])->output()),
            'BUNDLE' => "{$this->root}/new.bundle",
            'AGENT_OWNER' => '0:0',
            'FETCH_SECONDS' => '2',
            'GIT_CONFIG_COUNT' => '2',
            'GIT_CONFIG_KEY_0' => "url.{$this->root}/remote.insteadOf",
            'GIT_CONFIG_VALUE_0' => self::REMOTE,
            'GIT_CONFIG_KEY_1' => 'http.http://journal:54700/.extraHeader',
            'GIT_CONFIG_VALUE_1' => 'Authorization: Basic '.self::KEY,
        ])->run(['sh', $script ?? "{$folder}/prepare.sh"]);
    }

    /**
     * Runs the script in the mode with what was fetched, as the journal does: without a remote and without a key.
     */
    private function runWithBundle(string $mode, string|null $path = null): ProcessResult
    {
        return Process::env([
            'PATH' => $path ?? getenv('PATH'),
            'MODE' => $mode,
            'SOURCE' => "{$this->root}/project",
            'BUNDLE' => "{$this->root}/new.bundle",
            'AGENT_OWNER' => '0:0',
        ])->run(['sh', base_path(self::SCRIPT)]);
    }

    public function test_a_program_the_settings_of_a_repository_name_never_runs(): void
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

        $this->assertFileDoesNotExist("{$folder}/filter-ran");
        $this->assertFileDoesNotExist("{$folder}/watcher-ran");
    }

    /**
     * Makes an empty commit in the temporary project.
     */
    private function commit(string $message): void
    {
        $this->git([
            ...self::AUTHOR,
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

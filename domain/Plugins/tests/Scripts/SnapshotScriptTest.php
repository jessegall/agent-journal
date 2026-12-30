<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The snapshot script for real on a repository in a temporary folder: what changed, what was copied and what was
 * left out, and a refusal for a folder that is no repository.
 */
#[TestSubject('domain/Plugins/resources/snapshot/capture.sh')]
final class SnapshotScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'domain/Plugins/resources/snapshot/capture.sh';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/snapshot-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/checkout");
        File::ensureDirectoryExists("{$this->root}/copy");

        File::put("{$this->root}/checkout/kept.php", 'kept');
        File::put("{$this->root}/checkout/renamed.php", 'renamed');
        File::put("{$this->root}/checkout/deleted.php", 'deleted');
        File::put("{$this->root}/checkout/edited.php", 'one');

        $this->git(['init', '-q', '-b', 'main']);
        $this->git(['add', '-A']);
        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'one']);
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

    public function test_every_changed_path_is_named_and_only_allowed_bytes_are_copied(): void
    {
        $checkout = "{$this->root}/checkout";

        File::put("{$checkout}/edited.php", 'two');
        File::put("{$checkout}/staged.php", 'staged');
        File::put("{$checkout}/untracked.php", 'untracked');
        File::put("{$checkout}/.env", 'SECRET=1');
        File::put("{$checkout}/big.bin", str_repeat('x', 2048));

        $this->git(['add', 'staged.php']);
        $this->git(['mv', 'renamed.php', 'moved.php']);
        $this->git(['rm', '-q', 'deleted.php']);

        $lines = $this->capture([
            'REACH' => 'changes',
            'PRIVATE_FILES' => '.env',
            'MAX_FILE_BYTES' => '1024',
        ]);

        $this->assertContains("change\tA \tstaged.php", $lines);
        $this->assertContains("change\t M\tedited.php", $lines);
        $this->assertContains("change\t??\tuntracked.php", $lines);
        $this->assertContains("change\tR \trenamed.php -> moved.php", $lines);
        $this->assertContains("change\tD \tdeleted.php", $lines);
        $this->assertContains("lines\t1\t1\tedited.php", $lines);
        $this->assertNotContains("lines\t1\t1\tuntracked.php", $lines);
        $this->assertContains("denied\tprivate\t.env", $lines);
        $this->assertContains("denied\ttoo-large\tbig.bin", $lines);
        $this->assertSame("result\tcaptured", end($lines));
        $this->assertSame('two', File::get("{$this->root}/copy/edited.php"));
        $this->assertFileExists("{$this->root}/copy/moved.php");
        $this->assertFileDoesNotExist("{$this->root}/copy/deleted.php");
        $this->assertFileDoesNotExist("{$this->root}/copy/.env");
        $this->assertFileDoesNotExist("{$this->root}/copy/.git");
        $this->assertContains("file\t".hash('sha256', 'two')."\t3\tedited.php", $lines);
    }

    public function test_the_changes_count_from_where_the_branch_left_the_main_branch(): void
    {
        $this->git(['checkout', '-q', '-b', 'work']);

        $this->commit('edited.php', "one\ntwo");

        File::put("{$this->root}/checkout/untracked.php", 'untracked');

        $lines = $this->capture([
            'REACH' => 'changes',
            'MAIN_BRANCH' => 'main',
        ]);

        $this->assertContains("reach\tchanges", $lines);
        $this->assertContains("change\tM \tedited.php", $lines);
        $this->assertContains("lines\t1\t2\tedited.php", $lines);
        $this->assertContains("change\t??\tuntracked.php", $lines);
        $this->assertSame([], preg_grep('/^change\t.*kept\.php$/', $lines));
    }

    public function test_on_the_main_branch_the_changes_count_from_the_last_check_of_the_whole_project(): void
    {
        $checked = trim($this->git(['rev-parse', 'HEAD'])->output());

        $this->commit('edited.php', 'two');

        $since = $this->capture([
            'REACH' => 'changes',
            'SINCE' => $checked,
        ]);

        $unknown = $this->capture([
            'REACH' => 'changes',
            'SINCE' => str_repeat('a', 40),
        ]);

        $this->assertContains("change\tM \tedited.php", $since);
        $this->assertSame([], preg_grep('/^change/', $unknown));
    }

    public function test_it_says_which_part_of_the_copy_is_done_and_only_when_asked(): void
    {
        $command = 'sh "$0" 3>&1 > "$REPORT"';

        $settings = [
            'FOLDER' => "{$this->root}/checkout",
            'TARGET' => "{$this->root}/copy",
            'REPORT' => "{$this->root}/report",
        ];

        $run = static fn (array $more): string => Process::env([...$settings, ...$more])
            ->run(['sh', '-c', $command, base_path(self::SCRIPT)])
            ->throw()
            ->output();

        $this->assertSame('', $run([]));

        File::deleteDirectory("{$this->root}/copy");

        $shares = array_map(intval(...), explode("\n", trim($run(['SAYS_SHARE' => 'yes']))));

        $this->assertSame(80, end($shares));
        $this->assertSame(array_values(array_unique($shares)), $shares);
        $this->assertStringEndsWith("result\tcaptured\n", File::get("{$this->root}/report"));
    }

    #[TestWith([0])]
    #[TestWith([3])]
    #[TestWith([40])]
    public function test_against_a_commit_only_the_files_that_differ_are_copied(int $changed): void
    {
        foreach (range(1, 5000) as $number) {
            File::put("{$this->root}/checkout/file{$number}.php", 'one');
        }

        $this->git(['add', '-A']);
        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qm', 'many']);

        $head = trim($this->git(['rev-parse', 'HEAD'])->output());

        foreach (range(1, $changed) as $number) {
            if ($changed > 0) {
                File::put("{$this->root}/checkout/file{$number}.php", 'two');
            }
        }

        $lines = $this->capture(['AGAINST' => $head]);

        $this->assertCount($changed, File::allFiles("{$this->root}/copy", true));
        $this->assertCount($changed, preg_grep('/^file\t/', $lines));
        $this->assertContains("result\tcaptured", $lines);
    }

    public function test_against_a_commit_what_is_gone_is_named_and_what_was_uncommitted_then_travels(): void
    {
        $head = trim($this->git(['rev-parse', 'HEAD'])->output());

        File::delete("{$this->root}/checkout/deleted.php");

        $lines = $this->capture([
            'AGAINST' => $head,
            'DIRTY' => "kept.php\nundone-and-gone.php",
        ]);

        $this->assertContains("removed\tdeleted.php", $lines);
        $this->assertContains("removed\tundone-and-gone.php", $lines);
        $this->assertSame('kept', File::get("{$this->root}/copy/kept.php"));
        $this->assertCount(1, File::allFiles("{$this->root}/copy", true));
    }

    public function test_an_unknown_commit_copies_nothing(): void
    {
        $lines = $this->capture(['AGAINST' => str_repeat('a', 40)]);

        $this->assertSame(["result\tunknown-base"], $lines);
    }

    public function test_a_whole_check_names_what_is_not_committed(): void
    {
        File::put("{$this->root}/checkout/edited.php", 'two');
        File::put("{$this->root}/checkout/new.php", 'new');

        $dirty = preg_grep('/^dirty\t/', $this->capture([]));

        $this->assertEqualsCanonicalizing(["dirty\tedited.php", "dirty\tnew.php"], array_values($dirty));
    }

    public function test_a_check_of_the_whole_project_names_no_changes(): void
    {
        File::put("{$this->root}/checkout/edited.php", 'two');

        $lines = $this->capture(['REACH' => 'project']);

        $this->assertContains("reach\tproject", $lines);
        $this->assertSame([], preg_grep('/^(change|lines)/', $lines));
    }

    public function test_the_projects_own_settings_go_along_though_git_ignores_them_also_from_a_worktree(): void
    {
        $line = "config\t".base64_encode('{"paths":["app"]}');
        $settings = ['SETTINGS_FILE' => '.commandments/config.json'];

        $this->assertNotContains($line, $this->capture($settings));

        File::ensureDirectoryExists("{$this->root}/checkout/.commandments");

        File::put("{$this->root}/checkout/.commandments/config.json", '{"paths":["app"]}');
        File::put("{$this->root}/checkout/.git/info/exclude", ".commandments\n");

        $this->assertContains($line, $this->capture($settings));
        $this->assertNotContains($line, $this->capture([]));

        $this->git(['worktree', 'add', '-q', "{$this->root}/worktree"]);

        $this->assertContains($line, $this->capture([
            ...$settings,
            'FOLDER' => "{$this->root}/worktree",
        ]));
    }

    public function test_settings_that_are_private_or_lie_behind_a_link_do_not_go_along(): void
    {
        File::ensureDirectoryExists("{$this->root}/elsewhere");

        File::put("{$this->root}/elsewhere/config.json", '{}');
        File::put("{$this->root}/checkout/.env", 'KEY=1');

        File::link("{$this->root}/elsewhere", "{$this->root}/checkout/linked");

        foreach (['.env', '.git/config', 'linked/config.json'] as $file) {
            $lines = $this->capture([
                'SETTINGS_FILE' => $file,
                'PRIVATE_FILES' => '.env',
            ]);

            $this->assertSame([], preg_grep('/^config/', $lines));
        }
    }

    public function test_a_file_edited_while_it_is_copied_empties_the_copy_and_reports_changing(): void
    {
        $shims = "{$this->root}/shims";
        $real = trim(Process::run(['sh', '-c', 'command -v tar'])->output());

        File::ensureDirectoryExists($shims);
        // The file changes right after tar read it for the copy.
        File::put("{$shims}/tar", "#!/bin/sh\n{$real} \"\$@\"\n[ \"\$1\" != -cf ] || printf edited >> edited.php\n");
        File::chmod("{$shims}/tar", 0755);

        $lines = $this->capture(['PATH' => $shims.':'.getenv('PATH')]);

        $this->assertSame("result\tchanging", end($lines));
        $this->assertSame([], File::allFiles("{$this->root}/copy", true));
    }

    public function test_a_folder_that_is_no_repository_is_refused_and_nothing_is_copied(): void
    {
        File::deleteDirectory("{$this->root}/checkout/.git");

        $lines = $this->capture([]);

        $this->assertSame(["result\tunsupported-source"], $lines);
        $this->assertSame([], File::allFiles("{$this->root}/copy", true));
    }

    /**
     * The lines the script printed for the checkout, with the settings given.
     *
     * @param  array<string, string>  $settings
     * @return list<string>
     */
    private function capture(array $settings): array
    {
        $result = Process::env([
            'FOLDER' => "{$this->root}/checkout",
            'TARGET' => "{$this->root}/copy",
            ...$settings,
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $lines = explode("\n", $result->output());

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    /**
     * Runs Git in the checkout.
     *
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function git(array $arguments): ProcessResult
    {
        return Process::path("{$this->root}/checkout")->run(['git', ...$arguments])->throw();
    }

    /**
     * Commits the file with the text on the branch the checkout is on.
     */
    private function commit(string $file, string $text): void
    {
        File::put("{$this->root}/checkout/{$file}", $text);

        $this->git(['-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '-qam', 'two']);
    }
}

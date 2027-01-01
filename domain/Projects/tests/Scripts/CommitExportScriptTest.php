<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Projects/resources/file-transfer/lib/commit-export.sh')]
final class CommitExportScriptTest extends EngineTestCase
{
    private string $folder = '';

    public function test_the_files_of_a_commit_are_written_out_without_history(): void
    {
        $this->commit();

        $this->assertSame('exported 8192', $this->export());
        $this->assertSame('shop', File::get("{$this->folder}/out/shop.js"));
        $this->assertDirectoryDoesNotExist("{$this->folder}/out/.git");
    }

    public function test_files_are_written_as_git_stores_them(): void
    {
        $this->commit('printf \'* ident text eol=crlf\\n\' > .gitattributes && printf \'$Id$\\n\' > id.txt');

        $this->export();

        $this->assertSame("\$Id\$\n", File::get("{$this->folder}/out/id.txt"));
        $this->assertSame("a\n", File::get("{$this->folder}/out/a.txt"));
    }

    public function test_folders_count_toward_both_limits(): void
    {
        $this->commit('mkdir -p one/two/three && cp shop.js one/two/three/');

        $this->assertSame('too-large', $this->export(5, 100_000));
        $this->assertSame('too-large', $this->export(100, 12_000));
        $this->assertSame('exported 24576', $this->export(6, 100_000));
    }

    public function test_a_link_refuses_the_commit(): void
    {
        $this->commit('ln -s /etc/passwd secret');

        $this->assertSame('unsafe secret', $this->export());
        $this->assertSame([], File::files("{$this->folder}/out", true));
    }

    public function test_a_submodule_refuses_the_commit(): void
    {
        $submodule = 'git update-index --add --cacheinfo 160000,0123456789012345678901234567890123456789,library';

        $this->commit('true', $submodule);

        $this->assertSame('unsafe library', $this->export());
        $this->assertSame([], File::files("{$this->folder}/out", true));
    }

    #[TestWith([1, 1000])]
    #[TestWith([10, 5])]
    public function test_a_tree_over_a_limit_is_refused_before_anything_is_written(int $files, int $bytes): void
    {
        $this->commit('cp shop.js copy.js');

        $this->assertSame('too-large', $this->export($files, $bytes));
        $this->assertSame([], File::files("{$this->folder}/out", true));
    }

    /**
     * Makes a repository with one commit, after the given shell commands.
     */
    private function commit(string $before = 'true', string $after = 'true'): void
    {
        $this->folder = sys_get_temp_dir().'/commit-export-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/work");
        File::ensureDirectoryExists("{$this->folder}/out");
        File::put("{$this->folder}/work/shop.js", 'shop');
        File::put("{$this->folder}/work/a.txt", "a\n");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->folder));

        $git = 'git -c user.name=Test -c user.email=test@localhost';
        $script = "git init -q . && {$before} && git add -A && {$after} && {$git} commit -qm work";

        $result = Process::path("{$this->folder}/work")->run(['sh', '-c', $script]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
    }

    /**
     * What the script prints last.
     */
    private function export(int $files = 100, int $bytes = 100_000): string
    {
        $head = Process::path("{$this->folder}/work")->run(['git', 'rev-parse', 'HEAD']);

        $result = Process::env([
            'MODE' => 'export-commit',
            'STORE' => "{$this->folder}/work",
            'COMMIT' => trim($head->output()),
            'OUT' => "{$this->folder}/out",
            'COMMIT_FILES_LIMIT' => (string) $files,
            'COMMIT_BYTES_LIMIT' => (string) $bytes,
        ])->run(['sh', base_path('domain/Projects/resources/file-transfer/transfer.sh')]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());

        return trim($result->output());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers which changes require a new version of the machine program.
 */
#[TestSubject('tests/bin/check-program-version.sh')]
final class ProgramVersionScriptTest extends EngineTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal program version '.Str::ulid();
        $this->write('rust/Cargo.toml', "[workspace]\nmembers = [\"machine\", \"middle\", \"leaf\", \"other\"]\n");
        $this->write('rust/Cargo.lock', "version = 4\n");
        $this->crate('machine', 'middle');
        $this->crate('middle', 'leaf');
        $this->crate('leaf');
        $this->crate('other');
        $this->version('1.0.0');

        $cargo = <<<'SH'
            #!/bin/sh
            set -eu
            [ "$1" = tree ] && [ "$3" = --manifest-path ] && [ "$6" = machine ] || exit 1
            rust=${4%/Cargo.toml}
            printf 'machine v0.1.0 (%s/machine) \nmiddle v0.1.0 (%s/middle) \nleaf v0.1.0 (%s/leaf) \n' \
                "$rust" "$rust" "$rust"
            SH;

        $this->write('bin/cargo', $cargo."\n");
        File::chmod("{$this->folder}/bin/cargo", 0755);
        $this->git('init', '--quiet');
        $this->commit();
        $this->git('tag', 'program-1.0.0');
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[TestWith(['rust/leaf/src/lib.rs'])]
    #[TestWith(['rust/leaf/build.rs'])]
    #[TestWith(['rust/leaf/Cargo.toml'])]
    public function test_a_change_in_a_transitive_crate_needs_a_new_version(string $path): void
    {
        $this->write($path, File::get("{$this->folder}/{$path}")."\n");
        $this->commit();

        $this->assertSame(1, $this->check());

        $this->version('1.1.0');
        $this->commit();

        $this->assertSame(0, $this->check());
    }

    #[TestWith(['rust/leaf/tests/answer.rs'])]
    #[TestWith(['rust/other/src/lib.rs'])]
    public function test_changes_outside_the_program_can_keep_the_version(string $path): void
    {
        $this->write($path, "// Changed.\n");
        $this->commit();

        $this->assertSame(0, $this->check());
    }

    public function test_an_unchanged_dependency_tree_can_keep_the_version(): void
    {
        File::append("{$this->folder}/rust/Cargo.lock", "# Workspace metadata.\n");
        $this->commit();

        $this->assertSame(0, $this->check());
    }

    /**
     * Writes a crate with an optional dependency on a sibling.
     */
    private function crate(string $name, string $uses = ''): void
    {
        $manifest = "[package]\nname = \"{$name}\"\nversion = \"0.1.0\"\n";

        if ($uses !== '') {
            $manifest .= "[dependencies]\n{$uses} = { path = \"../{$uses}\" }\n";
        }

        $this->write("rust/{$name}/Cargo.toml", $manifest);
        $this->write("rust/{$name}/src/lib.rs", "// Library.\n");
        $this->write("rust/{$name}/build.rs", "fn main() {}\n");
    }

    /**
     * Writes the machine release declared by the checkout.
     */
    private function version(string $version): void
    {
        $this->write('resources/machines/program.json', "{\"lowest\":\"1.0.0\",\"protocol\":1,\"version\":\"{$version}\"}");
    }

    /**
     * Writes a file in the test checkout.
     */
    private function write(string $path, string $contents): void
    {
        $path = "{$this->folder}/{$path}";
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
    }

    /**
     * Records the files that the release check compares.
     */
    private function commit(): void
    {
        $this->git('add', '.');
        $this->git('commit', '--quiet', '-m', 'Workspace files');
    }

    /**
     * Runs Git in the test checkout.
     */
    private function git(string ...$arguments): void
    {
        Process::path($this->folder)->run([
            'git',
            '-c',
            'user.name=Journal test',
            '-c',
            'user.email=journal@example.test',
            '-c',
            'commit.gpgsign=false',
            '-c',
            'core.hooksPath=/dev/null',
            ...$arguments,
        ])->throw();
    }

    /**
     * Returns the exit status of the release check.
     */
    private function check(): int
    {
        return Process::path($this->folder)
            ->env(['PATH' => "{$this->folder}/bin:".getenv('PATH')])
            ->run(['sh', base_path('tests/bin/check-program-version.sh')])
            ->exitCode();
    }
}

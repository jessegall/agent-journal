<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Projects/resources/checkout/lib/extra-files.sh')]
final class ExtraFilesScriptTest extends EngineTestCase
{
    /**
     * @param  string  $manifest  the file that makes the project one of its language
     * @param  string  $installed  a folder its packages are installed in, which Git ignores
     */
    #[TestWith(['go.mod', 'vendor'])]
    #[TestWith(['pyproject.toml', '.venv'])]
    #[TestWith(['composer.json', 'vendor'])]
    #[TestWith(['package.json', 'node_modules'])]
    public function test_a_copy_takes_the_listed_ignored_files_of_the_project(string $manifest, string $installed): void
    {
        [$project, $copy] = $this->projectWithCopy($manifest, ".env\nconfig/local.pem\nmissing.key\n{$installed}/\n");

        File::put("{$project}/.env", "KEY=one\n");
        File::ensureDirectoryExists("{$project}/config");
        File::put("{$project}/config/local.pem", "pem\n");

        $output = $this->copy($project, $copy, ['.env', 'config/local.pem', 'missing.key']);

        $this->assertSame('', $output);
        $this->assertSame("KEY=one\n", File::get("{$copy}/.env"));
        $this->assertSame("pem\n", File::get("{$copy}/config/local.pem"));
        $this->assertFileDoesNotExist("{$copy}/missing.key");
    }

    public function test_a_file_reached_through_a_link_outside_the_path_or_not_ignored_stays_behind(): void
    {
        [$project, $copy] = $this->projectWithCopy('go.mod', ".env\nsecret\nlinked\nout\n");

        $outside = dirname($project).'/outside';

        File::ensureDirectoryExists($outside);

        File::put("{$outside}/secret", "outside\n");
        File::put("{$project}/plain.txt", "not ignored\n");
        File::put("{$project}/.env", "theirs\n");
        File::put("{$copy}/.env", "kept\n");

        symlink("{$outside}/secret", "{$project}/secret");
        symlink($outside, "{$project}/linked");

        $this->copy($project, $copy, ['secret', 'linked/secret', '../outside/secret', 'plain.txt', '.env']);

        $this->assertFileDoesNotExist("{$copy}/secret");
        $this->assertFileDoesNotExist("{$copy}/linked/secret");
        $this->assertFileDoesNotExist("{$copy}/plain.txt");
        $this->assertSame("kept\n", File::get("{$copy}/.env"));
    }

    /**
     * A project of one commit with what its Git ignores, and a clone of it.
     *
     * @param  string  $manifest
     * @param  string  $ignored
     * @return array{string, string}
     */
    private function projectWithCopy(string $manifest, string $ignored): array
    {
        $folder = sys_get_temp_dir().'/extra-files-'.Str::random(8);
        $project = "{$folder}/project";
        $copy = "{$folder}/copy";

        File::ensureDirectoryExists($project);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        File::put("{$project}/{$manifest}", "\n");
        File::put("{$project}/.gitignore", $ignored);

        $this->runIn($folder, ['git', 'init', '--quiet', $project]);
        $this->runIn($project, ['git', 'add', '.']);

        $this->runIn($project, [
            'git',
            '-c',
            'user.name=Test',
            '-c',
            'user.email=test@localhost',
            'commit',
            '--quiet',
            '-m',
            'start',
        ]);

        $this->runIn($folder, ['git', 'clone', '--quiet', $project, $copy]);

        return [$project, $copy];
    }

    /**
     * Copies the listed files and gives what was printed.
     *
     * @param  string  $project
     * @param  string  $copy
     * @param  list<string>  $paths
     * @return string
     */
    private function copy(string $project, string $copy, array $paths): string
    {
        $script = base_path('domain/Projects/resources/checkout/lib/extra-files.sh');
        $list = implode("\n", $paths);

        return $this->runIn($project, [
            'sh',
            '-c',
            '. "$1" && copy_extra_files "$2" "$3" "$4"',
            '-',
            $script,
            $project,
            $copy,
            $list,
        ]);
    }

    /**
     * Runs the command in the folder, which has to succeed, and gives all it printed.
     *
     * @param  string  $folder
     * @param  list<string>  $command
     * @return string
     */
    private function runIn(string $folder, array $command): string
    {
        $result = Process::path($folder)->run($command);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());

        return $result->output().$result->errorOutput();
    }
}

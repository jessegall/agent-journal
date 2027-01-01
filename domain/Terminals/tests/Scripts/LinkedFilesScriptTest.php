<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Which folder the program that reads files is started for. The program is a script that says how it was started.
 */
#[TestSubject('domain/Terminals/resources/linked-files/read.sh')]
final class LinkedFilesScriptTest extends EngineTestCase
{
    private const string PROGRAM = "#!/bin/sh\nread -r key\nprintf 'started %s %s with %s' \"\$1\" \"\$3\" \"\$key\"\n";

    /**
     * The journal's answer: the key of the program, for the key of the folder alone.
     */
    private const array JOURNAL = [
        'send_signed() {',
        '    [ "$1" = folder-key ] || return 1',
        '    case "$*" in *" folder=$FOLDER_KEY http://journal.test/projects/link/files") ;; *) return 1 ;; esac',
        '    printf "key-1\n"',
        '}',
    ];

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        File::ensureDirectoryExists(storage_path('framework/testing'));

        $this->root = realpath(storage_path('framework/testing')).'/linked-files';
        $program = "{$this->root}/cache/journal/files-program/".hash('sha256', self::PROGRAM);

        File::deleteDirectory($this->root);
        File::ensureDirectoryExists(dirname($program));
        File::ensureDirectoryExists("{$this->root}/home/work/project");
        File::put($program, self::PROGRAM);
        File::chmod($program, 0700);
        $journal = "{$this->root}/home/work/project/.journal/server";

        File::ensureDirectoryExists($journal);
        File::put("{$journal}/origin", "http://journal.test\n");
        File::put("{$journal}/key", 'folder-key');

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
    }

    public function test_it_starts_the_program_for_the_folder_the_terminal_is_in(): void
    {
        $folder = "{$this->root}/home/work/project";

        $this->assertSame("started files {$folder} with key-1", $this->startFor($folder, $folder)->output());
    }

    public function test_it_starts_nothing_for_a_folder_the_terminal_is_not_in(): void
    {
        $result = $this->startFor("{$this->root}/home/work/project", "{$this->root}/home/work");

        $this->assertFalse($result->successful());
        $this->assertSame('', $result->output());
    }

    public function test_it_starts_nothing_for_a_home_folder_or_one_around_it(): void
    {
        foreach (["{$this->root}/home", $this->root] as $folder) {
            $result = $this->startFor($folder, $folder);

            $this->assertFalse($result->successful(), $folder);
            $this->assertSame('', $result->output(), $folder);
        }
    }

    public function test_without_a_folder_it_reads_the_copy_the_terminal_is_in(): void
    {
        $project = "{$this->root}/home/work/project";
        $copy = "{$this->root}/home/copies/one";

        Process::path($project)->run(['git', 'init', '--quiet'])->throw();
        Process::path($project)->run([
            'git', '-c', 'user.name=Ada', '-c', 'user.email=ada@journal.test',
            'commit', '--quiet', '--allow-empty', '--message', 'First',
        ])->throw();
        Process::path($project)->run(['git', 'worktree', 'add', '--quiet', '--detach', $copy])->throw();

        $this->assertSame("started files {$copy} with key-1", $this->startFor(null, $copy)->output());

        File::ensureDirectoryExists("{$copy}/inside");
        File::ensureDirectoryExists("{$this->root}/home/elsewhere");
        Process::path("{$this->root}/home/elsewhere")->run(['git', 'init', '--quiet'])->throw();

        foreach ([$project, "{$copy}/inside", "{$this->root}/home/elsewhere", "{$this->root}/home"] as $folder) {
            $result = $this->startFor(null, $folder);

            $this->assertFalse($result->successful(), $folder);
            $this->assertSame('', $result->output(), $folder);
        }
    }

    /**
     * Runs the script as a terminal in one folder does, for a linked folder, or for the copy it is in.
     */
    private function startFor(string|null $linked, string $terminalFolder): ProcessResult
    {
        $values = [
            'READS_COPY' => $linked === null ? 'yes' : 'no',
            'FOLDER' => $linked ?? '/another-folder',
            'FOLDER_KEY' => 'link-1',
            'PRIVATE_NAMES' => '',
        ];

        foreach (['mac_arm', 'mac_intel', 'linux_arm', 'linux_intel'] as $system) {
            $values["PATH_{$system}"] = '/program';
            $values["DIGEST_{$system}"] = hash('sha256', self::PROGRAM);
        }

        $lines = array_map(
            static fn (string $name, string $value): string => "{$name}='{$value}'",
            array_keys($values),
            $values,
        );
        $script = File::get(base_path('domain/Terminals/resources/linked-files/read.sh'));

        array_push($lines, ...self::JOURNAL);

        return Process::path($terminalFolder)
            ->env([
                'HOME' => "{$this->root}/home",
                'XDG_CACHE_HOME' => "{$this->root}/cache",
                'JOURNAL_ORIGIN_FILE' => "{$this->root}/home/work/project/.journal/server/origin",
            ])
            ->run(['sh', '-c', implode("\n", [...$lines, $script])]);
    }
}

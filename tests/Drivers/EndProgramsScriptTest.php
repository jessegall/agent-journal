<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script that finds a part of an agent's shell line by its id and ends it, run for real through the stop script of
 * the agent image, beside programs that have to survive.
 */
#[ScriptTest('resources/terminal/lib/end-programs.sh')]
final class EndProgramsScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    /**
     * The folder with the programs of the image and what the scripts write.
     */
    private string $folder;

    /**
     * The id of the part each test ends.
     */
    private string $part;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = $this->scriptFolder();
        $this->part = (string) Str::ulid();

        File::ensureDirectoryExists("{$this->folder}/lib");
        File::copy(base_path('resources/terminal/lib/end-programs.sh'), "{$this->folder}/lib/end-programs.sh");
    }

    public function test_a_part_ends_with_what_it_started_and_the_rest_of_its_line_but_nothing_above_the_line(): void
    {
        $line = "journal-command-executor {$this->part} sh -c 'sleep 61 & sleep 61'; touch {$this->folder}/after";

        File::put("{$this->folder}/driver.sh", "sh -c \"\$1\"\ntouch {$this->folder}/line-ended\nexec sleep 60\n");

        $driver = $this->start(['sh', "{$this->folder}/driver.sh", $line]);
        $children = $this->programsUnder($driver->id(), 3);

        $this->assertTrue($this->stopPart($this->part)->successful());
        $this->waitForFile('line-ended');

        $this->assertSame("143\n", File::get("{$this->folder}/processes/{$this->part}.code"));
        $this->assertSame([], array_filter($children, self::runs(...)));
        $this->assertTrue($driver->running());
        $this->assertFileDoesNotExist("{$this->folder}/after");

        $driver->signal(SIGKILL);
    }

    public function test_programs_that_only_mention_the_part_survive(): void
    {
        $part = $this->start(['journal-command-executor', $this->part, 'sleep', '60']);
        $decoys = [
            $this->start(['sh', '-c', "sleep 60; : {$this->part}"]),
            $this->start(['sh', '-c', "sleep 60; : journal-command-executor {$this->part}"]),
            $this->start(['tail', '-f', '/dev/null', "{$this->folder}/bin/journal-command-executor", $this->part]),
            $this->start(['journal-command-executor', (string) Str::ulid(), 'sh', '-c', "sleep 60; : {$this->part}"]),
        ];

        $this->programsUnder($part->id(), 1);

        $this->assertTrue($this->stopPart($this->part)->successful());
        $this->assertFalse($part->running());

        foreach ($decoys as $decoy) {
            $this->assertTrue($decoy->running(), $decoy->command());

            $decoy->signal(SIGKILL);
        }
    }

    public function test_a_list_of_programs_that_was_cut_off_never_says_the_part_ended(): void
    {
        $part = $this->start(['journal-command-executor', $this->part, 'sleep', '60']);

        File::append("{$this->folder}/lib/end-programs.sh", "list_processes() {\n    echo '1 0 init'\n}\n");

        $this->assertTrue($this->stopPart($this->part)->failed());
        $this->assertTrue($part->running());
        $this->assertFileDoesNotExist("{$this->folder}/processes/{$this->part}.code");

        $part->signal(SIGKILL);
    }

    public function test_a_line_that_holds_the_stop_script_itself_is_left_alone_and_not_reported_as_ended(): void
    {
        $script = base_path(self::SCRIPTS.'/journal-process-stop.sh');
        $stop = "sh {$script} --part {$this->part} {$this->folder}/processes";

        $line = "journal-command-executor {$this->part} {$stop}; echo went on";
        $result = $this->environment()->run(['sh', '-c', $line]);

        $this->assertSame("went on\n", $result->output());
        $this->assertFileDoesNotExist("{$this->folder}/processes/{$this->part}.code");
    }

    public function test_an_id_that_is_no_whole_ulid_ends_nothing(): void
    {
        $part = $this->start(['journal-command-executor', $this->part, 'sleep', '60']);

        foreach (['', substr($this->part, 0, 25), substr($this->part, 0, 25).'.', "{$this->part}|x", '.*'] as $id) {
            $this->assertTrue($this->stopPart($id)->failed(), $id);
        }

        $this->assertTrue($part->running());

        $part->signal(SIGKILL);
    }

    public function test_a_part_of_another_user_is_left_alone(): void
    {
        $other = $this->start([
            'setpriv',
            '--reuid=65534',
            '--clear-groups',
            'journal-command-executor',
            $this->part,
            'sleep',
            '60',
        ]);

        $this->programsUnder($other->id(), 1);
        $this->stopPart($this->part);

        $this->assertTrue($other->running());

        $other->signal(SIGKILL);
    }

    public function test_a_part_that_ended_already_is_reported_as_ended(): void
    {
        $this->assertTrue($this->stopPart($this->part)->successful());
        $this->assertFileExists("{$this->folder}/processes/{$this->part}.code");
    }

    /**
     * Runs the stop script of the image for the part.
     */
    private function stopPart(string $part): ProcessResult
    {
        $script = base_path(self::SCRIPTS.'/journal-process-stop.sh');

        return $this->environment()->run(['sh', $script, '--part', $part, "{$this->folder}/processes"]);
    }

    /**
     * Starts the program with the programs of the image on its path.
     *
     * @param  list<string>  $command
     * @return InvokedProcess
     */
    private function start(array $command): InvokedProcess
    {
        return $this->environment()->start($command);
    }

    /**
     * What the scripts find in an agent's container, with the shared script beside them.
     */
    private function environment(): PendingProcess
    {
        return Process::env([
            ...$this->environmentIn($this->folder),
            'JOURNAL_BUNDLE' => $this->folder,
        ]);
    }

    /**
     * Every program under the process, once at least the given number of them runs.
     *
     * @param  int  $processId
     * @param  int  $count
     * @return list<int>
     */
    private function programsUnder(int $processId, int $count): array
    {
        do {
            Sleep::for(20)->milliseconds();

            $found = $this->childrenOf($processId);
        } while (count($found) < $count);

        return $found;
    }

    /**
     * The programs the process started, and those they started.
     *
     * @param  int  $processId
     * @return list<int>
     */
    private function childrenOf(int $processId): array
    {
        $children = @file_get_contents("/proc/{$processId}/task/{$processId}/children");
        $ids = array_map(intval(...), array_filter(explode(' ', (string) $children)));

        return [...$ids, ...array_merge(...array_map($this->childrenOf(...), $ids))];
    }

    /**
     * Whether the process runs; one that ended and waits for its parent to read its code does not.
     */
    private static function runs(int $processId): bool
    {
        $status = (string) @file_get_contents("/proc/{$processId}/status");

        return $status !== '' && ! str_contains($status, "State:\tZ");
    }

    /**
     * Waits until the script wrote the file.
     */
    private function waitForFile(string $name): void
    {
        while (! File::exists("{$this->folder}/{$name}")) {
            Sleep::for(20)->milliseconds();
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that finds a part of an agent's shell line by its id and ends it, run for real through the stop script of
 * the agent image, beside programs that have to survive.
 */
#[TestSubject('resources/terminal/lib/end-programs.sh')]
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
    private string $segmentId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = $this->scriptFolder();
        $this->segmentId = (string) Str::ulid();
    }

    public function test_a_part_ends_with_what_it_started_and_the_rest_of_its_line_but_nothing_above_the_line(): void
    {
        $line = "journal-command-executor {$this->segmentId} sh -c 'sleep 61 & sleep 61'; touch {$this->folder}/after";

        File::put("{$this->folder}/driver.sh", "sh -c \"\$1\"\ntouch {$this->folder}/line-ended\nexec sleep 60\n");

        $driver = $this->start(['sh', "{$this->folder}/driver.sh", $line]);
        $children = $this->programsUnder($driver->id(), 3);

        $this->assertTrue($this->stopSegment($this->segmentId)->successful());
        $this->waitForFile('line-ended');

        $this->assertSame("143\n", File::get("{$this->folder}/processes/{$this->segmentId}.code"));
        $this->assertSame([], array_filter($children, self::runs(...)));
        $this->assertTrue($driver->running());
        $this->assertFileDoesNotExist("{$this->folder}/after");

        $driver->signal(SIGKILL);
    }

    public function test_programs_that_only_mention_the_part_survive(): void
    {
        $segmentId = $this->start(['journal-command-executor', $this->segmentId, 'sleep', '60']);
        $decoys = [
            $this->start(['sh', '-c', "sleep 60; : {$this->segmentId}"]),
            $this->start(['sh', '-c', "sleep 60; : journal-command-executor {$this->segmentId}"]),
            $this->start(['tail', '-f', '/dev/null', "{$this->folder}/bin/journal-command-executor", $this->segmentId]),
            $this->start(['journal-command-executor', (string) Str::ulid(), 'sh', '-c', "sleep 60; : {$this->segmentId}"]),
        ];

        $this->programsUnder($segmentId->id(), 1);

        $this->assertTrue($this->stopSegment($this->segmentId)->successful());
        $this->assertFalse($segmentId->running());

        foreach ($decoys as $decoy) {
            $this->assertTrue($decoy->running(), $decoy->command());

            $decoy->signal(SIGKILL);
        }
    }

    public function test_a_list_of_programs_that_was_cut_off_never_says_the_part_ended(): void
    {
        $segmentId = $this->start(['journal-command-executor', $this->segmentId, 'sleep', '60']);

        File::append("{$this->folder}/lib/end-programs.sh", "list_processes() {\n    echo '1 0 init'\n}\n");

        $this->assertTrue($this->stopSegment($this->segmentId)->failed());
        $this->assertTrue($segmentId->running());
        $this->assertFileDoesNotExist("{$this->folder}/processes/{$this->segmentId}.code");

        $segmentId->signal(SIGKILL);
    }

    public function test_a_line_that_holds_the_stop_script_itself_is_left_alone_and_not_reported_as_ended(): void
    {
        $script = base_path(self::SCRIPTS.'/journal-process-stop.sh');
        $stop = "sh {$script} --part {$this->segmentId} {$this->folder}/processes";

        $line = "journal-command-executor {$this->segmentId} {$stop}; echo went on";
        $result = $this->environment()->run(['sh', '-c', $line]);

        $this->assertSame("went on\n", $result->output());
        $this->assertFileDoesNotExist("{$this->folder}/processes/{$this->segmentId}.code");
    }

    public function test_an_id_that_is_no_whole_ulid_ends_nothing(): void
    {
        $segmentId = $this->start(['journal-command-executor', $this->segmentId, 'sleep', '60']);

        foreach (['', substr($this->segmentId, 0, 25), substr($this->segmentId, 0, 25).'.', "{$this->segmentId}|x", '.*'] as $id) {
            $this->assertTrue($this->stopSegment($id)->failed(), $id);
        }

        $this->assertTrue($segmentId->running());

        $segmentId->signal(SIGKILL);
    }

    public function test_a_part_of_another_user_is_left_alone(): void
    {
        $other = $this->start([
            'setpriv',
            '--reuid=65534',
            '--clear-groups',
            'journal-command-executor',
            $this->segmentId,
            'sleep',
            '60',
        ]);

        $this->programsUnder($other->id(), 1);
        $this->stopSegment($this->segmentId);

        $this->assertTrue($other->running());

        $other->signal(SIGKILL);
    }

    public function test_a_part_that_ended_already_is_reported_as_ended(): void
    {
        $this->assertTrue($this->stopSegment($this->segmentId)->successful());
        $this->assertFileExists("{$this->folder}/processes/{$this->segmentId}.code");
    }

    public function test_what_an_ended_command_left_in_a_session_of_its_own_ends_only_with_a_stop(): void
    {
        $left = $this->leaveRunning('sleep 63');
        $newerId = (string) Str::ulid();
        $newer = $this->leaveRunning("journal-command-executor {$newerId} sleep 63");
        $mention = $this->start(['sh', '-c', "sleep 60; : JOURNAL_SEGMENT={$this->segmentId}"]);
        $ofNewer = [$newer, ...$this->programsAbove($newer, 'sleep 63')];

        $this->assertTrue(self::runs($left));
        $this->assertTrue($this->stopSegment($this->segmentId)->successful());

        $this->assertFalse(self::runs($left));
        $this->assertSame($ofNewer, array_values(array_filter($ofNewer, self::runs(...))));
        $this->assertTrue($mention->running());

        $mention->signal(SIGKILL);
        $this->assertTrue($this->stopSegment($newerId)->successful());
        $this->assertSame([], array_filter($ofNewer, self::runs(...)));
    }

    public function test_a_stop_starts_no_program_for_each_one_that_was_left(): void
    {
        $this->assertLessThan($this->callsOfLook(1) + 30, $this->callsOfLook(30));
    }

    public function test_nothing_a_command_left_ends_while_an_agent_it_started_works(): void
    {
        File::put("{$this->folder}/lib/staying/made-up.txt", "(^|[ /])made-up-agent(:| |$)\n");
        File::put("{$this->folder}/bin/made-up-agent", "#!/bin/sh\nsleep 63\nexit\n");
        chmod("{$this->folder}/bin/made-up-agent", 0755);

        $left = $this->leaveRunning('sleep 63');
        $agent = $this->leaveRunning('made-up-agent');

        $this->assertNothingEnds([$left, $agent, ...$this->programsUnder($agent, 1)]);
    }

    public function test_nothing_a_command_left_ends_while_a_terminal_it_started_is_open(): void
    {
        $left = $this->leaveRunning('sleep 63');
        $terminal = $this->leaveRunning("script -qc 'sleep 63' /dev/null");

        $this->assertNothingEnds([$left, $terminal, ...$this->programsUnder($terminal, 1)]);
    }

    /**
     * Stops the part, which has to leave the programs running, and ends them after.
     *
     * @param  list<int>  $commands
     */
    private function assertNothingEnds(array $commands): void
    {
        $this->assertTrue($this->stopSegment($this->segmentId)->successful());
        $this->assertSame($commands, array_values(array_filter($commands, self::runs(...))));

        foreach ($commands as $command) {
            posix_kill($command, SIGKILL);
        }
    }

    /**
     * Runs a command as the part that ends at once and leaves the line running in a session of its own, and gives the
     * program it left.
     */
    private function leaveRunning(string $line): int
    {
        $script = "setsid {$line} < /dev/null > /dev/null 2>&1 & echo \$!";
        $result = $this->environment()->run(['journal-command-executor', $this->segmentId, 'sh', '-c', $script]);

        return (int) $result->output();
    }

    /**
     * The most programs the script starts in one look, to end a command that left the given number of them running.
     */
    private function callsOfLook(int $count): int
    {
        $segmentId = (string) Str::ulid();
        $log = "{$this->folder}/{$segmentId}.log";
        $leave = "for i in \$(seq {$count}); do setsid sleep 63 < /dev/null > /dev/null 2>&1 & done";

        $stop = <<<'SH'
            . "$JOURNAL_BUNDLE/lib/end-programs.sh"
            for program in cut grep head id sed sort tr; do
                eval "$program() { echo $program >> '$2'; command $program \"\$@\"; }"
            done
            eval "sleep() { echo look >> '$2'; command sleep \"\$@\"; }"
            end_leftovers "$1"
            marked_with "$(list_marks)" "$(list_processes)" "$1"
            SH;

        $this->environment()->run(['journal-command-executor', $segmentId, 'sh', '-c', $leave])->throw();
        $result = $this->environment()->run(['sh', '-c', $stop, 'stop', $segmentId, $log])->throw();

        $this->assertSame('', $result->output());

        return (int) File::lines($log)
            ->filter()
            ->chunkWhile(static fn (string $call): bool => $call !== 'look')
            ->max(static fn (Enumerable $look): int => $look->count());
    }

    /**
     * Runs the stop script of the image for the part.
     */
    private function stopSegment(string $segmentId): ProcessResult
    {
        $script = base_path(self::SCRIPTS.'/journal-process-stop.sh');

        return $this->environment()->run(['sh', $script, '--part', $segmentId, "{$this->folder}/processes"]);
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
     * What the scripts find in an agent's container.
     */
    private function environment(): PendingProcess
    {
        return Process::env($this->environmentIn($this->folder));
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
     * The programs between the process and the one with the command line, and that one, once it runs. The others the
     * process starts, such as those that report its start, may end at any time.
     *
     * @param  int  $processId
     * @param  string  $commandLine
     * @return list<int>
     */
    private function programsAbove(int $processId, string $commandLine): array
    {
        do {
            Sleep::for(20)->milliseconds();

            $program = array_find(
                $this->childrenOf($processId),
                static fn (int $id): bool => self::commandLineOf($id) === $commandLine,
            );
        } while ($program === null);

        $found = [];

        for ($above = $program; $above !== $processId; $above = self::parentOf($above)) {
            array_unshift($found, $above);
        }

        return $found;
    }

    /**
     * The words the process was started with.
     */
    private static function commandLineOf(int $processId): string
    {
        return str_replace("\0", ' ', rtrim((string) @file_get_contents("/proc/{$processId}/cmdline"), "\0"));
    }

    /**
     * The process that started the process.
     */
    private static function parentOf(int $processId): int
    {
        $status = (string) @file_get_contents("/proc/{$processId}/status");

        return (int) Str::match('/^PPid:\s+(\d+)$/m', $status);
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

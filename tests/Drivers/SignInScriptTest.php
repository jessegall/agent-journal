<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that lends a program in a container its sign-in from memory, run for real.
 */
#[TestSubject('app/Drivers/scripts/journal-provider-sign-in.sh')]
final class SignInScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'app/Drivers/scripts/journal-provider-sign-in.sh';

    /**
     * Stands in for what a made-up sign-in holds.
     */
    private const string COPY = '{"tokens":{"refresh_token":""}}';

    private string $folder = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/sign-in-'.Str::lower(Str::random(8));

        foreach (['turn', 'memory', 'home'] as $name) {
            File::ensureDirectoryExists("{$this->folder}/{$name}");
        }

        File::put("{$this->folder}/turn/sign-in.json", self::COPY);
        File::put("{$this->folder}/turn/sign-in-at", "{$this->folder}/home/auth.json");

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    #[TestWith([0], 'the program ends well')]
    #[TestWith([3], 'the program fails')]
    public function test_the_program_reads_the_copy_alone_from_memory_and_it_is_gone_at_its_end(int $code): void
    {
        $program = 'cat home/auth.json; echo; ls -l memory/*.json | cut -c1-10; ls turn; exit '.$code;

        $ran = $this->runLent($program);

        $this->assertSame($code, $ran->exitCode());
        $this->assertSame(self::COPY."\n-r--------\nsign-in-at\n", $ran->output());
        $this->assertSame([], File::files("{$this->folder}/memory", hidden: true));
    }

    public function test_a_stopped_program_leaves_no_copy(): void
    {
        $this->runLent('cat memory/*.json > seen; kill -s TERM 0');

        $this->assertSame(self::COPY, File::get("{$this->folder}/seen"));
        $this->assertSame([], File::files("{$this->folder}/memory", hidden: true));
    }

    public function test_a_start_removes_the_copies_of_programs_that_are_gone_and_leaves_the_others(): void
    {
        $alive = getmypid();

        File::put("{$this->folder}/memory/999999999.json", self::COPY);
        File::put("{$this->folder}/memory/{$alive}.json", self::COPY);

        $this->runLent('ls memory > seen');

        $seen = File::get("{$this->folder}/seen");

        $this->assertStringNotContainsString('999999999', $seen);
        $this->assertStringContainsString("{$alive}.json", $seen);
    }

    /**
     * Runs the shell line as the program that is lent the sign-in, in a process group of its own.
     */
    private function runLent(string $program): ProcessResult
    {
        $line = [base_path(self::SCRIPT), "{$this->folder}/turn", 'sh', '-c', $program];

        return Process::path($this->folder)
            ->env(['JOURNAL_SIGN_IN_FOLDER' => "{$this->folder}/memory"])
            ->run(['perl', '-e', 'setpgrp; exec @ARGV', 'sh', ...$line]);
    }
}

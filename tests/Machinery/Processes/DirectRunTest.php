<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Console\Commands\RunProcessCommand;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\RunsDirectLines;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * A line an agent runs directly goes through the same admission as a hook: a refusal starts nothing and names its
 * request, an admitted line runs supervised and answers its output number and results.
 */
#[TestsMachinery(RunProcessCommand::class)]
final class DirectRunTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsDirectLines;

    #[TimeLimit(10, 'It admits and runs printf through the signed channel.')]
    public function test_process_run_line_refuses_or_runs_and_prints_its_output_number(): void
    {
        $this->journal->relayAgentCommands($this->start);

        $this->artisan('process:run', ['--line' => 'acme verify'])
            ->expectsOutputToContain('Nothing in this request started.')
            ->assertExitCode(1);
        $this->artisan('process:run', ['--line' => 'printf direct'])
            ->expectsOutputToContain('direct')
            ->assertExitCode(0);
    }

    /**
     * A line that fails on standard error, as a compiler does, shows its errors in the reply, not only a pointer to them.
     */
    #[TimeLimit(10, 'It admits and runs ls through the signed channel.')]
    public function test_what_a_line_prints_on_standard_error_is_shown(): void
    {
        $this->journal->relayAgentCommands($this->start);

        $this->artisan('process:run', ['--line' => 'ls /missing-folder-of-the-test'])
            ->expectsOutputToContain('missing-folder-of-the-test')
            ->assertExitCode(2);
    }
}

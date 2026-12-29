<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

#[TestSubject('scripts/lib/cluster-journal.sh')]
final class ClusterJournalScriptTest extends EngineTestCase
{
    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::missing();

        // Only the pause between two tries returns at once; the watcher of a slow answer keeps its time.
        $this->docker->addExecutable('pause', "#!/bin/sh\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker->stop();

        parent::tearDown();
    }

    public function test_running_work_is_asked_again_when_the_journal_gives_no_answer(): void
    {
        $run = $this->ask(<<<'SH'
            run_in_app() {
                [ -f "$HOME/asked" ] || { : > "$HOME/asked"; echo 'could not translate host name postgres'; return 1; }
                echo 'an agent works'
            }
            SH);

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame('an agent works', $run->output);
    }

    public function test_it_gives_up_with_the_last_error_when_the_time_is_over(): void
    {
        $run = $this->ask(
            'run_in_app() { echo "could not translate host name postgres"; return 1; }',
            ['JOURNAL_ANSWER_RETRY_SECONDS' => '0'],
        );

        $this->assertFalse($run->hasSucceeded());
        $this->assertSame('could not translate host name postgres', $run->output);
    }

    #[TestWith(['SQLSTATE[08006] connection refused', 1, true, 2])]
    #[TestWith(['SQLSTATE[08006] connection refused', 5, false, 3])]
    #[TestWith(['SQLSTATE[40P01] deadlock detected', 1, true, 2])]
    #[TestWith(['SQLSTATE[42P07] the table is there', 1, false, 1])]
    public function test_migrations_run_again_only_when_they_lost_the_database_or_met_another_change(
        string $error,
        int $failures,
        bool $succeeds,
        int $runs,
    ): void {
        $this->docker->addExecutable('docker', <<<SH
            #!/bin/sh
            echo "\$*" >> "\$HOME/runs"
            [ "\$(wc -l < "\$HOME/runs")" -gt {$failures} ] || { echo '{$error}'; exit 1; }
            SH);

        $run = $this->ask('', command: 'migrate_in_new_container');

        $this->assertSame($succeeds, $run->hasSucceeded(), $run->output.$run->errorOutput);
        $this->assertCount($runs, File::lines("{$this->docker->home}/runs")->filter()->all());
    }

    /**
     * @param  string  $app
     * @param  array<string, string>  $environment
     * @param  string  $command
     * @return ShellRun
     */
    private function ask(string $app, array $environment = [], string $command = 'ask_running_work'): ShellRun
    {
        $library = dirname(__DIR__, 2).'/scripts/lib/cluster-journal.sh';
        $script = "{$this->docker->home}/script.sh";

        File::put($script, implode("\n", [
            "set -eu\n. '{$library}'",
            'sleep() { if [ "$1" = 5 ]; then pause; else command sleep "$1"; fi; }',
            $app,
            $command,
        ]));

        return $this->docker->run($script, $environment);
    }
}

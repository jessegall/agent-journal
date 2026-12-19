<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;

/**
 * The transfer's step behind its screen, run for real in a shell: Esc stops the step and waits for its end.
 */
#[ScriptTest('domain/Projects/resources/terminal/lib/transfer-files.sh')]
final class TransferScriptTest extends EngineTestCase
{
    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_esc_stops_the_step_and_no_file_moves_after_the_screen_closed(): void
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/transfer-stop.sh', [
            'RELEASE' => dirname(__DIR__, 4),
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        $result = (string) file_get_contents("{$this->docker->home}/result");

        $this->assertStringContainsString('status=1', $result);
        $this->assertStringContainsString('cancelled=yes', $result);
        $this->assertStringContainsString('still_runs=no', $result);
    }

    public function test_a_stop_while_a_file_is_replaced_leaves_the_files_after_it(): void
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/stop-between-files.sh', [
            'RELEASE' => dirname(__DIR__, 4),
        ]);

        $this->assertSame("one\n", file_get_contents("{$this->docker->home}/result"));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

#[ScriptTest('domain/Terminals/resources/terminal/lib/terminal-display.sh')]
final class TerminalDisplayScriptTest extends EngineTestCase
{
    public function test_the_driver_is_shown_again_after_the_process_that_shows_it_was_stopped(): void
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $driver = base_path('tests/Fixtures/Terminals/display-driver.sh');

        $result = Process::timeout(20)->run([
            'script',
            '--quiet',
            '--return',
            '--command',
            "stty rows 20 columns 80; sh '{$display}' '{$driver}'",
            '/dev/null',
        ]);

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('shown again', $result->output());
    }

    public function test_the_driver_ends_with_its_terminal(): void
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $driver = base_path('tests/Fixtures/Terminals/lasting-driver.sh');
        $pidFile = tempnam(sys_get_temp_dir(), 'driver');

        unlink($pidFile);

        $terminal = Process::timeout(20)->start([
            'script',
            '--quiet',
            '--command',
            "stty rows 20 columns 80; exec sh '{$display}' sh '{$driver}' '{$pidFile}'",
            '/dev/null',
        ]);

        $terminal->waitUntil(static fn (): bool => is_file($pidFile));

        $driverPid = (int) file_get_contents($pidFile);

        $this->assertTrue(posix_kill($driverPid, 0));

        $terminal->signal(SIGKILL);

        $this->assertTrue($this->hasEnded($driverPid), 'The driver goes on without its terminal.');
    }

    /**
     * Whether the process is gone within a few seconds.
     */
    private function hasEnded(int $pid): bool
    {
        return Process::timeout(8)->run(['timeout', '6', 'sh', '-c', "while kill -0 {$pid} 2>/dev/null; do sleep 0.1; done"])
            ->successful();
    }
}

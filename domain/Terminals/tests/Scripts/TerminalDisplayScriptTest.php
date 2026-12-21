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
}

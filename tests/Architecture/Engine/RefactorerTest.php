<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tools\Refactoring\PHP\Support\Refactorer;

/**
 * Checks the exit status of a crashed refactor tool.
 */
#[TestSubject(Refactorer::class)]
final class RefactorerTest extends TestCase
{
    public function test_a_tool_can_show_its_help_without_arguments(): void
    {
        $script = dirname(__DIR__, 3).'/tools/refactor';

        foreach (['rename-extension', 'move-classes'] as $name) {
            $process = new Process([PHP_BINARY, $script, $name, '--help']);

            $process->run();

            self::assertSame(0, $process->getExitCode());
            self::assertStringContainsString($name, $process->getOutput());
        }
    }

    public function test_a_crashed_tool_exits_with_failure(): void
    {
        $fixture = dirname(__DIR__, 2).'/Fixtures/RefactorTools/CrashTool.php';
        $process = new Process([PHP_BINARY, $fixture]);

        $process->run();

        self::assertNotSame(0, $process->getExitCode());
        self::assertStringContainsString('fixture crash', $process->getOutput().$process->getErrorOutput());
    }
}

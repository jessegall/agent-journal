<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\HookWorkerPool;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookWorkerPool::class)]
final class HookWorkerPoolTest extends EngineTestCase
{
    public function test_a_worker_that_dies_is_replaced_and_its_replacement_reads_the_same_opcode_cache(): void
    {
        $pool = new Process([
            PHP_BINARY,
            '-d',
            'opcache.enable_cli=1',
            '-d',
            'opcache.file_cache=',
            '-d',
            'opcache.file_update_protection=0',
            base_path('tests/Fixtures/HookWorkers/keep-running.php'),
        ]);

        $pool->start();

        try {
            [$first, $cached] = $this->runningWorker($pool);
            $this->assertSame(0, $cached);
            $this->assertTrue(posix_kill($first, SIGKILL));

            [$replacement, $cached] = $this->runningWorker($pool);
            $this->assertNotSame($first, $replacement);
            $this->assertSame(1, $cached);

            $pool->signal(SIGTERM);
            $this->assertSame(0, $pool->wait());
            $this->assertFalse(posix_kill($replacement, 0));
        } finally {
            $pool->stop();
        }
    }

    /**
     * Waits for the worker to report its PID and whether the file was already compiled.
     *
     * @return array{int, int}
     */
    private function runningWorker(Process $pool): array
    {
        $ready = '';
        $reported = $pool->waitUntil(static function (string $type, string $text) use (&$ready): bool {
            if ($type === Process::OUT) {
                $ready .= $text;
            }

            return str_contains($ready, "\n");
        });

        $this->assertTrue($reported, $pool->getErrorOutput());

        [$pid, $cached] = explode(' ', trim($ready));

        return [(int) $pid, (int) $cached];
    }
}

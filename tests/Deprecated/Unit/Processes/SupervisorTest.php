<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Execution\SpawnedProcess;
use Tests\Deprecated\TestCase;

/**
 * The supervisor runs control flow, builtins and argv spawns, each segment with its own record and its own end.
 */
final class SupervisorTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/supervisor-'.bin2hex(random_bytes(4));
        mkdir($this->folder.'/project', recursive: true);
    }

    public function test_a_killed_child_is_signalled_with_no_status_code(): void
    {
        $process = SpawnedProcess::start(
            ['sleep', '5'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->folder,
            ['PATH' => (string) getenv('PATH')],
        );
        $this->assertInstanceOf(SpawnedProcess::class, $process);

        $process->kill(9);

        $end = $process->wait();
        $this->assertSame(SegmentEndType::Signalled, $end->type);
        $this->assertFalse($end->hasStatus());
    }
}

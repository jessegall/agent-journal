<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Queue\RecordWorkerHeartbeat;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

#[EngineTest(RecordWorkerHeartbeat::class)]
final class RecordWorkerHeartbeatTest extends EngineTestCase
{
    public function test_each_worker_loop_touches_the_heartbeat_file(): void
    {
        $heartbeat = sys_get_temp_dir().'/worker-'.Str::random(8).'/heartbeat';

        config(['journal.worker_heartbeat' => $heartbeat]);

        Event::dispatch(new Looping('redis', 'default'));

        $this->assertFileExists($heartbeat);
    }

    public function test_a_worker_without_a_heartbeat_file_writes_nothing(): void
    {
        config(['journal.worker_heartbeat' => null]);

        $files = $this->spy(Filesystem::class);

        Event::dispatch(new Looping('redis', 'default'));

        $files->shouldNotHaveReceived('put');
    }
}

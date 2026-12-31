<?php

declare(strict_types=1);

namespace Tests\Engine\Queue;

use App\Engine\Queue\StartedWorker;
use Carbon\CarbonImmutable;
use Illuminate\Process\FakeInvokedProcess;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedWorker::class)]
final class StartedWorkerTest extends EngineTestCase
{
    public function test_a_worker_is_killed_in_the_middle_of_its_job(): void
    {
        $process = new FakeInvokedProcess('php artisan queue:work', Process::describe()->runsFor(5));

        new StartedWorker($process, CarbonImmutable::now())->breakOff();

        $this->assertTrue($process->hasReceivedSignal(SIGKILL));
    }

    public function test_a_worker_that_is_let_go_gets_to_finish_its_job(): void
    {
        $process = new FakeInvokedProcess('php artisan queue:work', Process::describe()->runsFor(5));

        new StartedWorker($process, CarbonImmutable::now())->finish();

        $this->assertTrue($process->hasReceivedSignal(SIGTERM));
        $this->assertFalse($process->hasReceivedSignal(SIGKILL));
    }
}

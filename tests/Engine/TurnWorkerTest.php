<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Sessions\TurnWorker;
use Carbon\CarbonImmutable;
use Illuminate\Process\FakeInvokedProcess;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnWorker::class)]
final class TurnWorkerTest extends EngineTestCase
{
    public function test_a_worker_is_killed_in_the_middle_of_its_turn(): void
    {
        $process = new FakeInvokedProcess('php artisan queue:work', Process::describe()->runsFor(5));

        new TurnWorker($process, 1, CarbonImmutable::now())->breakOff();

        $this->assertTrue($process->hasReceivedSignal(SIGKILL));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine\Background;

use App\Engine\Background\BackgroundWorker;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\Fixtures\BackgroundWork\BackgroundWorkDomain;
use Tests\Fixtures\BackgroundWork\WorkCounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BackgroundWorker::class)]
final class BackgroundWorkerTest extends EngineTestCase
{
    public function test_work_that_fails_is_reported_and_holds_up_no_other(): void
    {
        Exceptions::fake();

        $counts = $this->app->instance(WorkCounts::class, new WorkCounts());

        $this->runDomain(BackgroundWorkDomain::class);

        $worker = $this->app->make(BackgroundWorker::class);

        $worker->run();
        $worker->run();

        $worker->stop();

        $this->assertSame([2, 1], [$counts->rounds, $counts->ends]);

        Exceptions::assertReported(RuntimeException::class);
    }
}

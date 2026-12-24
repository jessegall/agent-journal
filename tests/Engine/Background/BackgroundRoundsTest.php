<?php

declare(strict_types=1);

namespace Tests\Engine\Background;

use App\Engine\Background\BackgroundRounds;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\Fixtures\BackgroundWork\BackgroundWorkDomain;
use Tests\Fixtures\BackgroundWork\WorkCounts;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(BackgroundRounds::class)]
final class BackgroundRoundsTest extends EngineTestCase
{
    public function test_work_that_fails_is_reported_and_holds_up_no_other(): void
    {
        Exceptions::fake();

        $counts = $this->app->instance(WorkCounts::class, new WorkCounts());

        $this->runDomain(BackgroundWorkDomain::class);

        $rounds = $this->app->make(BackgroundRounds::class);

        $rounds->run();
        $rounds->run();
        $rounds->stop();

        $this->assertSame([2, 1], [$counts->rounds, $counts->ends]);

        Exceptions::assertReported(RuntimeException::class);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Support\LookForSaidWords;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(LookForSaidWords::class)]
final class LookForSaidWordsTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_scheduling_the_search_reads_no_records(): void
    {
        $actor = $this->actor();
        $event = new DeskCalled('1', $actor->actorId(), 'Blocked');
        $source = $this->app->make(LookForSaidWords::class);

        DB::enableQueryLog();

        $job = $source->jobFor($event)->get();

        $this->assertSame([], DB::getQueryLog());
        $this->assertInstanceOf(StartSaidAutomations::class, $job);
        $this->assertSame($event, $job->event);
    }
}

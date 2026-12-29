<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\SetAsideHookGauge;
use App\Engine\Sessions\HookEventLog;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SetAsideHookGauge::class)]
final class SetAsideHookGaugeTest extends EngineTestCase
{
    public function test_it_counts_only_the_hooks_that_are_never_tried_again(): void
    {
        $log = $this->app->make(HookEventLog::class);

        $this->seedHookPayload('actor-1', 'hook-1', '01mas000000000000000000001', '{}');

        foreach (range(1, 3) as $ignored) {
            $log->countFailure('actor-1');
        }

        $this->travel(1)->hours();
        $log->reopenDue();
        $log->countFailure('actor-1');

        $this->assertFalse($this->app->make(SetAsideHookGauge::class)->read()->get()->isOverLimit());

        $this->travel(1)->hours();
        $log->reopenDue();
        $log->countFailure('actor-1');

        $this->assertSame(1.0, $this->app->make(SetAsideHookGauge::class)->read()->get()->value);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Jobs\StartSaidAutomations;
use Domain\Automation\Listeners\LookForSaidWords;
use Domain\Automation\Tests\Support\DeskCalled;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(LookForSaidWords::class)]
final class LookForSaidWordsTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_whoever_says_something_waits_for_no_search(): void
    {
        Queue::fake([StartSaidAutomations::class]);

        $actor = $this->actor();

        $this->automationOn(SaidTriggerData::word('blocked'));

        Queue::assertNotPushed(StartSaidAutomations::class);

        DB::enableQueryLog();

        event(new DeskCalled('1', $actor->actorId(), 'Blocked'));

        $this->assertSame([], DB::getQueryLog());

        Queue::assertPushed(
            StartSaidAutomations::class,
            static fn (StartSaidAutomations $job): bool => $job->event->text === 'Blocked',
        );
    }
}

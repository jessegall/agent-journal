<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Events\DemoRunChanged;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(StopDemoCommand::class)]
final class StopDemoTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_stop_is_told_once(): void
    {
        $demo = $this->demo();

        $this->journal->dispatched([new StopDemoCommand($demo->id)], function (AssertableJournal $journal): void {
            $journal->assertRaised(DemoRunChanged::class, times: 1);
        });

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);
    }
}

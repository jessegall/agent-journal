<?php

declare(strict_types=1);

namespace Tests\Engine\Dispatching;

use App\Engine\Dispatching\EngineBell;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Dispatching\EngineTrial;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsEngineTrials;

#[TestSubject(EngineBell::class)]
final class EngineBellTest extends EngineTestCase
{
    use RunsEngineTrials;

    public function test_committed_work_rings_and_quiet_does_not(): void
    {
        $this->engineTrial(entries: 1, during: function (EngineTrial $trial): void {
            $trial->startedEngine();

            $bell = $this->app->make(EngineBell::class);
            $bell->subscribe();
            $bell->waitForRing(1);

            $trial->give(1);

            $this->assertTrue($bell->waitForRing(2000));
            $this->assertFalse($bell->waitForRing(1));
        });
    }
}

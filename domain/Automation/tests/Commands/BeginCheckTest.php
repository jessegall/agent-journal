<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Automation\Commands\BeginCheck\BeginCheckCommand;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\StartsChecks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(BeginCheckCommand::class)]
final class BeginCheckTest extends EngineTestCase
{
    use MakesAutomations;
    use StartsChecks;

    public function test_the_time_of_a_check_counts_from_its_own_beginning(): void
    {
        $check = $this->dueCheck();
        $attempt = $this->attemptOf($check);
        $reservedUntil = $this->reservationOf($check);

        $this->travel(10)->minutes();
        $this->dispatch(new BeginCheckCommand($check->id, 'another attempt'));

        $this->assertTrue($reservedUntil->equalTo($this->reservationOf($check)));

        $this->dispatch(new BeginCheckCommand($check->id, $attempt));

        $this->assertTrue($reservedUntil->isBefore($this->reservationOf($check)));
    }

    /**
     * Until when the check is reserved for its attempt.
     */
    private function reservationOf(AutomationResource $check): CarbonImmutable
    {
        return CarbonImmutable::parse($this->stored($check->id)->check_at->get());
    }
}

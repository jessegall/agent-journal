<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HearConnectionServiceCommand::class)]
final class HearConnectionServiceTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_the_time_is_kept_once_a_minute_at_most(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();
        $this->offerProcessLine();
        $this->freezeSecond();
        $this->dispatch(new HearConnectionServiceCommand());

        $first = MachineKeys::query()->sole()->service_seen_at->get();

        $this->travel(30)->seconds();
        $this->dispatch(new HearConnectionServiceCommand());

        $this->assertSame($first, MachineKeys::query()->sole()->service_seen_at->get());

        $this->travel(31)->seconds();
        $this->dispatch(new HearConnectionServiceCommand());

        $this->assertNotSame($first, MachineKeys::query()->sole()->service_seen_at->get());
    }
}

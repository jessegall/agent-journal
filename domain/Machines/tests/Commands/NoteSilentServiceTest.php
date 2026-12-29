<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Commands\NoteSilentService\NoteSilentServiceCommand;
use Domain\Machines\Events\MachineServiceChanged;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteSilentServiceCommand::class)]
final class NoteSilentServiceTest extends EngineTestCase
{
    use EnrollsMachines;

    public function test_a_silent_service_is_told_once_and_again_when_it_comes_back(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->processMachine();
        $this->dispatch(new HearConnectionServiceCommand());

        $this->recordEvents();

        $this->travel(4)->minutes();
        $this->dispatch(new NoteSilentServiceCommand());

        $this->assertRaised(MachineServiceChanged::class);
        $this->assertTrue(MachineKeys::kept()->get()->silent_since->isDefined());

        $this->dispatch(new HearConnectionServiceCommand());

        $this->assertTrue(MachineKeys::kept()->get()->silent_since->isEmpty());
    }

    public function test_a_service_heard_a_minute_ago_is_not_silent(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->processMachine();
        $this->dispatch(new HearConnectionServiceCommand());

        $this->travel(1)->minutes();
        $this->dispatch(new NoteSilentServiceCommand());

        $this->assertTrue(MachineKeys::kept()->get()->silent_since->isEmpty());
    }
}

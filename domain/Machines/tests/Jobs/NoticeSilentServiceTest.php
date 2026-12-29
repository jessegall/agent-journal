<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Jobs;

use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Events\MachineConnectionChanged;
use Domain\Machines\Events\MachineServiceChanged;
use Domain\Machines\Jobs\NoticeSilentService;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoticeSilentService::class)]
final class NoticeSilentServiceTest extends EngineTestCase
{
    use ConnectsMachines;
    use EnrollsMachines;

    public function test_a_service_silent_for_three_minutes_is_noticed(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->processMachine();
        $this->dispatch(new HearConnectionServiceCommand());
        $this->travel(4)->minutes();

        $this->recordEvents();

        $this->app->call([new NoticeSilentService(), 'handle']);

        $this->assertRaised(MachineServiceChanged::class);
    }

    public function test_a_worker_that_just_stopped_reporting_is_noticed(): void
    {
        $this->actor();
        $this->onlineMachine();
        $this->travel(150)->seconds();

        $this->recordEvents();

        $this->app->call([new NoticeSilentService(), 'handle']);

        $this->assertRaised(MachineConnectionChanged::class);
    }
}

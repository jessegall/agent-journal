<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Listeners;

use App\Engine\DomainSwitches\Events\DomainsReloaded;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\Settings\Events\SettingUpdated;
use Domain\Core\Agents\AgentsDomain;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Listeners\TellConnectionsOfSwitches;
use Domain\Machines\MachinesDomain;
use Domain\Machines\Support\ConnectDoors;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TellConnectionsOfSwitches::class)]
final class TellConnectionsOfSwitchesTest extends EngineTestCase
{
    public function test_a_switched_off_domain_closes_every_door(): void
    {
        Bus::fake([TellConnections::class]);

        $switched = new DomainSwitchUpdated('x', false, MachinesDomain::class);

        $this->app->make(TellConnectionsOfSwitches::class)->handle($switched);

        Bus::assertDispatched(TellConnections::class, static fn (TellConnections $job): bool => $job->isClosed);
    }

    public function test_the_switch_of_another_domain_and_of_on_tells_nothing(): void
    {
        Bus::fake([TellConnections::class]);

        $listener = $this->app->make(TellConnectionsOfSwitches::class);

        $listener->handle(new DomainSwitchUpdated('x', false, AgentsDomain::class));
        $listener->handle(new DomainSwitchUpdated('x', true, MachinesDomain::class));

        Bus::assertNotDispatched(TellConnections::class);
    }

    public function test_a_door_setting_and_a_reload_send_the_state_anew(): void
    {
        Bus::fake([TellConnections::class]);

        $listener = $this->app->make(TellConnectionsOfSwitches::class);

        $listener->handle(new SettingUpdated(ConnectDoors::INTERNET));
        $listener->handle(new DomainsReloaded());

        Bus::assertDispatchedTimes(TellConnections::class, 2);
    }
}

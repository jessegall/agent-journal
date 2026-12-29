<?php

declare(strict_types=1);

namespace Domain\Machines\Listeners;

use App\Engine\DomainSwitches\Events\DomainsReloaded;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\Settings\Events\SettingUpdated;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\MachinesDomain;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
use Domain\Projects\ProjectsDomain;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Notifies the connection service when a switch changes which doors are open: those of the two doors, and that of the
 * domain.
 */
final readonly class TellConnectionsOfSwitches
{
    /**
     * The domains whose switch turns this one off.
     */
    private const array SWITCHES = [MachinesDomain::class, ProjectsDomain::class];

    public function __construct(private Dispatcher $jobs) {}

    /**
     * Sends the state anew. A domain that goes off closes every door first, while it still runs here.
     */
    public function handle(SettingUpdated|DomainSwitchUpdated|DomainsReloaded $event): void
    {
        if ($event instanceof DomainsReloaded) {
            $this->jobs->dispatch(new TellConnections());
        }

        if ($event instanceof SettingUpdated && in_array($event->key, $this->doorSettings(), true)) {
            $this->jobs->dispatch(new TellConnections());
        }

        if ($event instanceof DomainSwitchUpdated && ! $event->isOn && in_array($event->domain, self::SWITCHES, true)) {
            $this->jobs->dispatch(new TellConnections(isClosed: true));
        }
    }

    /**
     * The settings that open and close a door.
     *
     * @return list<string>
     */
    private function doorSettings(): array
    {
        return [MachineNetwork::SETTING, ConnectDoors::INTERNET];
    }
}

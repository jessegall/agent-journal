<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Support\MachineNetwork;
use Tests\Support\WritesUpdaterReports;

/**
 * Opens the journal to the machines on the home network, as an owner and the host do together.
 */
trait ReportsMachineNetwork
{
    use WritesUpdaterReports;

    /**
     * Turns the network on as an owner, before the host reported anything.
     */
    protected function openMachineNetwork(): void
    {
        config(['app.url' => 'http://localhost:54700']);

        $this->reportFolder();
        $this->actingOwner();
        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));
    }

    /**
     * Has the host report its name and number there; gives the fingerprint of its certificate.
     */
    protected function reportMachineNetwork(int $port = 54719): string
    {
        $pin = 'sha256//'.base64_encode(str_repeat('x', 32));

        $report = json_encode([
            'name' => 'Ada.local',
            'ip' => '192.168.10.2',
            'port' => $port,
            'pin' => $pin,
            'reportedAt' => now()->getTimestamp(),
        ], JSON_THROW_ON_ERROR);

        $this->writeReport('machine-network-report', $report);

        return $pin;
    }
}

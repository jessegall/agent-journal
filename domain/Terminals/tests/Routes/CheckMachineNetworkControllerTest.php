<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Http\Controllers\CheckMachineNetworkController;
use Domain\Terminals\Support\MachineNetwork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(CheckMachineNetworkController::class)]
final class CheckMachineNetworkControllerTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_the_front_door_refuses_traffic_by_default_and_after_the_owner_turns_it_off(): void
    {
        $this->reportFolder();
        $this->get('/machines/network/check')->assertNotFound();
        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));

        $this->get('/machines/network/check')->assertNoContent();

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'off'));
        $this->get('/machines/network/check')->assertNotFound();
    }
}

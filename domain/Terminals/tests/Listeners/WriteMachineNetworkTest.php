<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Listeners\WriteMachineNetwork;
use Domain\Terminals\Support\MachineNetwork;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(WriteMachineNetwork::class)]
final class WriteMachineNetworkTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_the_hosts_switch_follows_the_setting(): void
    {
        $folder = $this->reportFolder();

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));
        $this->assertSame("network\n", File::get($folder.'/machine-network'));

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'off'));
        $this->assertSame("off\n", File::get($folder.'/machine-network'));
    }
}

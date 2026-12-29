<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Listeners;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Machines\Listeners\WriteMachineNetwork;
use Domain\Machines\Support\MachineNetwork;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(WriteMachineNetwork::class)]
final class WriteMachineNetworkTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_the_switch_of_the_host_follows_the_setting(): void
    {
        $this->reportFolder();

        $folder = (string) config('journal.updates.folder');

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));
        $this->assertSame("network\n", File::get("{$folder}/requests/machine-network"));

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'off'));
        $this->assertSame("off\n", File::get("{$folder}/requests/machine-network"));
    }
}

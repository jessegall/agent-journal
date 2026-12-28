<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Terminals\Listeners\WriteMachineNetwork;
use Domain\Terminals\Support\MachineNetwork;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(WriteMachineNetwork::class)]
final class WriteMachineNetworkTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['machine-network'])]
    #[TestWith(['network/machines'])]
    public function test_the_switch_of_the_host_and_that_of_the_door_follow_the_setting(string $file): void
    {
        $folder = $this->reportFolder();

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'network'));
        $this->assertSame("network\n", File::get("{$folder}/{$file}"));

        $this->dispatch(new UpdateSettingCommand(MachineNetwork::SETTING, 'off'));
        $this->assertSame("off\n", File::get("{$folder}/{$file}"));
    }
}

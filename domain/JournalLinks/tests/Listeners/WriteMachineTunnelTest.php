<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Listeners;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\JournalLinks\Listeners\WriteMachineTunnel;
use Domain\JournalLinks\Support\MachineTunnel;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(WriteMachineTunnel::class)]
final class WriteMachineTunnelTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_the_front_door_switch_follows_the_setting(): void
    {
        $this->reportFolder();
        $folder = (string) config('journal.updates.folder');

        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, true));
        $this->assertSame('on', File::get("{$folder}/tunnel-switch/machine-tunnel"));

        $this->dispatch(new UpdateSettingCommand(MachineTunnel::SETTING, false));
        $this->assertSame('off', File::get("{$folder}/tunnel-switch/machine-tunnel"));
    }
}

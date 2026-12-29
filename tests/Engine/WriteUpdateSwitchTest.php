<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Listeners\WriteUpdateSwitch;
use App\Engine\Updates\NetworkAddress;
use App\Engine\Updates\UpdateFolder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteUpdateSwitch::class)]
final class WriteUpdateSwitchTest extends EngineTestCase
{
    public function test_switching_automatic_updates_on_and_back_writes_the_switch_for_the_host_updater(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::AUTOMATIC, true));

        $this->assertSame('on', trim((string) file_get_contents("{$folder}/requests/auto")));

        $this->dispatch(new ResetSettingCommand(UpdateFolder::AUTOMATIC));

        $this->assertSame('off', trim((string) file_get_contents("{$folder}/requests/auto")));
    }

    public function test_switching_the_build_cache_clear_on_writes_it_for_the_host_updater(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::CLEAR_BUILD_CACHE, true));

        $this->assertSame('clear', trim((string) file_get_contents("{$folder}/requests/build-cache")));
    }

    public function test_switching_hot_reload_on_writes_it_for_the_development_stack(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertSame('on', trim((string) file_get_contents("{$folder}/requests/hot-reload")));
    }

    public function test_closing_the_pages_on_the_home_network_and_opening_them_again_writes_it_for_the_host(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(NetworkAddress::SETTING, false));

        $this->assertSame('off', trim((string) file_get_contents("{$folder}/requests/network-switch")));

        $this->dispatch(new ResetSettingCommand(NetworkAddress::SETTING));

        $this->assertSame('on', trim((string) file_get_contents("{$folder}/requests/network-switch")));
    }
}

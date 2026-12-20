<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Listeners\WriteUpdateSwitch;
use App\Engine\Updates\UpdateFolder;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(WriteUpdateSwitch::class)]
final class WriteUpdateSwitchTest extends EngineTestCase
{
    public function test_switching_automatic_updates_on_and_back_writes_the_switch_for_the_host_updater(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::AUTOMATIC, true));

        $this->assertSame('on', trim((string) file_get_contents("{$folder}/auto")));

        $this->dispatch(new ResetSettingCommand(UpdateFolder::AUTOMATIC));

        $this->assertSame('off', trim((string) file_get_contents("{$folder}/auto")));
    }

    public function test_switching_the_build_cache_clear_on_writes_it_for_the_host_updater(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::CLEAR_BUILD_CACHE, true));

        $this->assertSame('clear', trim((string) file_get_contents("{$folder}/build-cache")));
    }

    public function test_switching_hot_reload_on_writes_it_for_the_development_stack(): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        $this->actor();

        $this->dispatch(new UpdateSettingCommand(UpdateFolder::HOT_RELOAD, true));

        $this->assertSame('on', trim((string) file_get_contents("{$folder}/hot-reload")));
    }
}

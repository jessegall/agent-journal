<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Engine\TestDomainTestCase;

#[CommandTest(ResetSettingCommand::class)]
final class ResetSettingTest extends TestDomainTestCase
{
    public function test_a_reset_removes_the_value_and_raises_the_setting_change(): void
    {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand('boxes.label_prefix', 'Rack'));

        $this->recordEvents();

        $this->dispatch(new ResetSettingCommand('boxes.label_prefix'));

        $this->assertFalse(SettingValue::query()->withKey('boxes.label_prefix')->exists());
        $this->assertRaised(SettingUpdated::class);
    }
}

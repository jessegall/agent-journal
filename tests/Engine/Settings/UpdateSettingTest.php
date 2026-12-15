<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Engine\TestDomainTestCase;

#[CommandTest(UpdateSettingCommand::class)]
final class UpdateSettingTest extends TestDomainTestCase
{
    public function test_a_declared_setting_keeps_the_value_it_is_given(): void
    {
        $this->actor();
        $this->recordEvents();

        $this->dispatch(new UpdateSettingCommand('boxes.label_prefix', 'Rack'));

        $this->assertSame('Rack', SettingValue::query()->withKey('boxes.label_prefix')->firstOrFail()->value);
        $this->assertRaised(SettingUpdated::class);
    }

    public function test_an_undeclared_key_is_refused(): void
    {
        $this->actor();

        $this->expectException(SettingRefused::class);

        $this->dispatch(new UpdateSettingCommand('nothing.here', 'x'));
    }

    public function test_a_value_of_the_wrong_type_is_refused(): void
    {
        $this->actor();

        $this->expectException(SettingRefused::class);

        $this->dispatch(new UpdateSettingCommand('boxes.label_prefix', 3));
    }
}

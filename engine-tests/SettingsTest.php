<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Settings;
use App\Engine\Testing\Attributes\EngineTest;

#[EngineTest(Settings::class)]
final class SettingsTest extends TestDomainTestCase
{
    public function test_a_setting_answers_its_default_its_value_and_its_default_again(): void
    {
        $settings = $this->app->make(Settings::class);
        $actor = $this->actor()->getKey();

        $this->assertSame('Shelf', $settings->valueOf('shelves.label_prefix'));

        $this->dispatch(new UpdateSettingCommand($actor, 'shelves.label_prefix', 'Rack'));
        $this->assertSame('Rack', $settings->valueOf('shelves.label_prefix'));

        $this->dispatch(new ResetSettingCommand($actor, 'shelves.label_prefix'));
        $this->assertSame('Shelf', $settings->valueOf('shelves.label_prefix'));
    }

    public function test_an_undeclared_key_and_a_wrong_type_are_refused(): void
    {
        $actor = $this->actor()->getKey();

        $this->assertThrows(fn () => $this->dispatch(new UpdateSettingCommand($actor, 'nothing.here', 'x')), SettingRefused::class);
        $this->assertThrows(fn () => $this->dispatch(new UpdateSettingCommand($actor, 'shelves.label_prefix', 3)), SettingRefused::class);
    }
}

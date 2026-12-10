<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Contracts\SettingCommandFactory;
use App\Deprecated\Settings\Contracts\SettingsSource;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Enums\GroupSwitch;
use App\Deprecated\Settings\Setting\SettingRegistry;
use PhpOption\Option;
use PHPUnit\Framework\Assert;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;

/**
 * The settings of a test, changed through the settings commands as the actor in place and read as the application
 * reads them, and a stored record of broken text for the tests of what reading it does.
 */
trait ArrangesSettings
{
    /**
     * Changes the owner's setting to the value through its command, against the owner's stored revision.
     */
    public function setting(string $owner, Setting $setting, string|bool|int|Decimal $value): self
    {
        $commands = $this->app->make(SettingCommandFactory::class);
        $revision = $this->settingsRevision($owner);

        $this->run(match (true) {
            $setting instanceof StringSetting && is_string($value) => $commands->string($setting, $value, $revision),
            $setting instanceof BooleanSetting && is_bool($value) => $commands->boolean($setting, $value, $revision),
            $setting instanceof IntegerSetting && is_int($value) => $commands->integer($setting, $value, $revision),
            $setting instanceof DecimalSetting && $value instanceof Decimal => $commands->decimal(
                $setting,
                $value,
                $revision,
            ),
            default => throw FixtureRefused::settingValue($setting->key()),
        });

        return $this;
    }

    /**
     * Switches the owner's settings group off through its command, against the owner's stored revision.
     */
    public function switchGroupOff(string $owner, ToggleGroup $group): self
    {
        $address = $this->app->make(SettingRegistry::class)->ownerOf($group);
        $reference = new GroupReference($address->owner, $address->key);
        $revision = $this->settingsRevision($owner);
        $this->run(new SwitchSettingGroupCommand($reference, GroupSwitch::Off, $revision));

        return $this;
    }

    /**
     * The setting's value as the application reads it now.
     */
    private function settingOf(Setting $setting): string|bool|int|Decimal
    {
        $this->app->forgetScopedInstances();
        $settings = $this->app->make(SettingsSource::class);

        return match (true) {
            $setting instanceof StringSetting => $settings->string($setting),
            $setting instanceof BooleanSetting => $settings->boolean($setting),
            $setting instanceof IntegerSetting => $settings->integer($setting),
            $setting instanceof DecimalSetting => $settings->decimal($setting),
            default => throw FixtureRefused::settingValue($setting->key()),
        };
    }

    /**
     * The revision the owner's settings are at, as a settings page reads it; 0 before any change.
     */
    public function settingsRevision(string $owner): int
    {
        return Option::fromValue(SettingsRecord::query()->ownedBy($owner)->first())->map(
            fn (SettingsRecord $record) => $record->revision,
        )->getOrElse(0);
    }

    public function assertSetting(Setting $setting, string|bool|int|Decimal $expected): self
    {
        $actual = $this->settingOf($setting);
        Assert::assertEquals(
            $expected,
            $actual,
            "The setting {$setting->key()} holds another value.",
        );

        return $this;
    }

    /**
     * Stores this text as the owner's settings document as it is, valid or not, for a test of how a read takes it.
     */
    public function malformedStoredSetting(string $owner, string $storedText): self
    {
        $existing = Option::fromValue(SettingsRecord::query()->ownedBy($owner)->first());
        $existing->getOrCall(fn (): SettingsRecord => SettingsRecord::create($owner));
        SettingsRecord::withoutTimestamps(fn () => SettingsRecord::query()->ofOwners([$owner])
            ->update(['document' => $storedText]));

        return $this;
    }
}

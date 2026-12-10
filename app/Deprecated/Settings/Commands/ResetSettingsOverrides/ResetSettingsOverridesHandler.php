<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\ResetSettingsOverrides;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Data\SettingData;
use App\Deprecated\Settings\Data\SettingGroupData;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Dtos\InheritedSettingValue;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Enums\SettingSource;
use Generator;
use App\Deprecated\Settings\Commands\ResetSettingsOverrides\ResetSettingsOverridesCommand;

/**
 * Resets each changed setting of the group, each against the revision the last reset made, in one transaction; a group
 * changed meanwhile is refused with its current revision and nothing is reset.
 *
 * @deprecated
 */
final readonly class ResetSettingsOverridesHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(private SettingsCatalogue $catalogue) {}

    /**
     * @return Generator<int, SetSettingCommand, SettingsChange, int>
     */
    public function handle(ResetSettingsOverridesCommand $command): Generator
    {
        $revision = $command->expectedRevision;

        foreach ($this->changedSettings($command) as $setting) {
            $reference = new SettingReference($setting->identity->owner, $setting->identity->key);

            $change = yield from $this->childResult(
                new SetSettingCommand($reference, new InheritedSettingValue(), $revision),
            );

            $revision = $change->revision;
        }

        return $revision;
    }

    /**
     * The settings of the group that hold a value of their own.
     *
     * @return list<SettingData>
     */
    private function changedSettings(ResetSettingsOverridesCommand $command): array
    {
        $changed = [];

        foreach ($this->catalogue->owner($command->owner)->groups as $group) {
            if ($this->isSelectedGroup($group, $command)) {
                array_push($changed, ...array_filter($group->settings, $this->isOverridden(...)));
            }
        }

        return $changed;
    }

    private function isOverridden(SettingData $setting): bool
    {
        return $setting->source === SettingSource::Override;
    }

    private function isSelectedGroup(
        SettingGroupData $group,
        ResetSettingsOverridesCommand $command,
    ): bool {
        return $group->identity->key === $command->group;
    }
}

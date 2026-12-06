<?php

declare(strict_types=1);

namespace App\Settings\Commands\ResetSettingsOverrides;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Enums\SettingSource;
use Generator;

/**
 * Resets each changed setting of the group, each against the revision the last reset made, in one transaction; a group
 * changed meanwhile is refused with its current revision and nothing is reset.
 */
final readonly class ResetSettingsOverridesHandler implements CommandHandler
{
    public function __construct(private SettingsCatalogue $catalogue) {}

    /**
     * @return Generator<int, ResetSettingCommand, SettingsChange, int>
     */
    public function handle(ResetSettingsOverridesCommand $command): Generator
    {
        $revision = $command->expectedRevision;

        foreach ($this->changedSettings($command) as $setting) {
            $reference = new SettingReference($setting->identity->owner, $setting->identity->key);

            $change = (yield from Child::run(new ResetSettingCommand($reference, $revision)))->get();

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
            if ($group->identity->key === $command->group) {
                array_push($changed, ...array_filter($group->settings, $this->isOverridden(...)));
            }
        }

        return $changed;
    }

    private function isOverridden(SettingData $setting): bool
    {
        return $setting->source === SettingSource::Override;
    }
}

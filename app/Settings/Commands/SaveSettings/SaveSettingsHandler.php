<?php

declare(strict_types=1);

namespace App\Settings\Commands\SaveSettings;

use App\Bus\Child;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Commands\SetDecimalSetting\SetDecimalSettingCommand;
use App\Settings\Commands\SetIntegerChoice\SetIntegerChoiceCommand;
use App\Settings\Commands\SetIntegerSetting\SetIntegerSettingCommand;
use App\Settings\Commands\SetStringChoice\SetStringChoiceCommand;
use App\Settings\Commands\SetStringSetting\SetStringSettingCommand;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\Data\IntegerChoiceValueData;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingsChange;
use App\Settings\Data\StringChoiceValueData;
use App\Settings\Dtos\Decimal;
use App\Settings\Dtos\SettingReference;
use App\Settings\Dtos\SubmittedSetting;
use App\Settings\Enums\SettingType;
use App\Settings\SettingValuePresentation;
use Generator;

/**
 * Sends each changed setting's own command in the catalogue's order, each against the revision the last one made, in
 * one transaction; a value left out or already held is not sent.
 */
final readonly class SaveSettingsHandler implements CommandHandler
{
    public function __construct(private SettingsCatalogue $catalogue) {}

    /**
     * @return Generator<int, Command<SettingsChange>, SettingsChange, int>
     */
    public function handle(SaveSettingsCommand $command): Generator
    {
        $revision = $command->expectedRevision;
        $sent = $this->textsByKey($command->settings);

        foreach ($this->changedSettings($command->owner, $sent) as $setting) {
            $text = $sent[$setting->identity->key];

            $change = (yield from Child::run($this->commandFor($setting, $text, $revision)))->get();

            $revision = $change->revision;
        }

        return $revision;
    }

    /**
     * The editable settings of the owner whose sent text differs from what they hold, in the catalogue's order.
     *
     * @param  array<string, string>  $sent
     * @return list<SettingData>
     */
    private function changedSettings(string $owner, array $sent): array
    {
        $changed = [];

        foreach ($this->catalogue->owner($owner)->groups as $group) {
            foreach (array_filter($group->settings, SettingValuePresentation::isEditable(...)) as $setting) {
                if ($this->isChangedBy($setting, $sent)) {
                    $changed[] = $setting;
                }
            }
        }

        return $changed;
    }

    /**
     * @param  list<SubmittedSetting>  $settings
     * @return array<string, string>
     */
    private function textsByKey(array $settings): array
    {
        $texts = [];

        foreach ($settings as $setting) {
            $texts[$setting->key] = $setting->text;
        }

        return $texts;
    }

    /**
     * Whether the form sent the setting a text other than the one it holds.
     *
     * @param  array<string, string>  $values
     */
    private function isChangedBy(SettingData $setting, array $values): bool
    {
        $key = $setting->identity->key;

        return array_key_exists($key, $values) && $values[$key] !== SettingValuePresentation::textOf($setting);
    }

    /**
     * @return Command<SettingsChange>
     */
    private function commandFor(SettingData $setting, string $text, int $revision): Command
    {
        $reference = new SettingReference($setting->identity->owner, $setting->identity->key);

        return match (true) {
            $setting->default instanceof StringChoiceValueData => new SetStringChoiceCommand($reference, $text, $revision),
            $setting->default instanceof IntegerChoiceValueData => new SetIntegerChoiceCommand($reference, (int) $text, $revision),
            $setting->type === SettingType::Boolean => new SetBooleanSettingCommand($reference, $text === '1', $revision),
            $setting->type === SettingType::Integer => new SetIntegerSettingCommand($reference, (int) $text, $revision),
            $setting->type === SettingType::Decimal => new SetDecimalSettingCommand($reference, Decimal::parse($text), $revision),
            default => new SetStringSettingCommand($reference, $text, $revision),
        };
    }
}

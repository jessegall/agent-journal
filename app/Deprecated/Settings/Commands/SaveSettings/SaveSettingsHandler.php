<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\SaveSettings;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\SettingData;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Dtos\BooleanSettingValue;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Dtos\DecimalSettingValue;
use App\Deprecated\Settings\Dtos\IntegerChoiceValue;
use App\Deprecated\Settings\Dtos\IntegerSettingValue;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\SubmittedSetting;
use App\Deprecated\Settings\Dtos\TextChoiceValue;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\SettingValuePresentation;
use Generator;
use App\Deprecated\Settings\Commands\SaveSettings\SaveSettingsCommand;

/**
 * Sends each changed setting's own command in the catalogue's order, each against the revision the last one made, in
 * one transaction; a value left out or already held is not sent.
 *
 * @deprecated
 */
final readonly class SaveSettingsHandler implements CommandHandler
{
    use InteractsWithBus;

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

            $change = yield from $this->childResult($this->commandFor($setting, $text, $revision));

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
            $setting->default instanceof StringChoiceValueData => new SetSettingCommand(
                $reference,
                new TextChoiceValue($text),
                $revision,
            ),
            $setting->default instanceof IntegerChoiceValueData => new SetSettingCommand(
                $reference,
                new IntegerChoiceValue((int) $text),
                $revision,
            ),
            $setting->type === SettingType::Boolean => new SetSettingCommand(
                $reference,
                new BooleanSettingValue($text === '1'),
                $revision,
            ),
            $setting->type === SettingType::Integer => new SetSettingCommand(
                $reference,
                new IntegerSettingValue((int) $text),
                $revision,
            ),
            $setting->type === SettingType::Decimal => new SetSettingCommand(
                $reference,
                new DecimalSettingValue(Decimal::parse($text)),
                $revision,
            ),
            default => new SetSettingCommand($reference, new TextSettingValue($text), $revision),
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use App\Settings\Data\SettingData;
use App\Settings\Data\StringChoiceConstraintsData;
use App\Settings\Data\StringChoiceOptionData;
use App\Settings\Data\StringChoiceValueData;
use App\Settings\Enums\SettingSource;
use App\Settings\Enums\SettingType;
use App\Settings\SettingsValues;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting as the Settings page edits it: its key and words, its value as text, how it is edited (a choice, on or
 * off, or text) and whether the owner changed it from its default.
 */
#[TypeScript]
final class SettingRowView extends Data
{
    /**
     * @param  list<string>  $options
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $description,
        public readonly string|null $text,
        public readonly bool $isEditable,
        public readonly string $editor,
        public readonly array $options,
        public readonly bool $isChanged,
    ) {}

    public static function fromSetting(SettingData $setting): self
    {
        $isChoice = $setting->default instanceof StringChoiceValueData;
        $constraints = $setting->constraints;

        $settingText = SettingsValues::textOf($setting);
        $isSettingEditable = SettingsValues::isEditable($setting);

        $editor = match (true) {
            $isChoice => 'choice',
            $setting->type === SettingType::Boolean => 'toggle',
            default => 'text',
        };

        $choiceKeys = $constraints instanceof StringChoiceConstraintsData
            ? array_map(fn (StringChoiceOptionData $option) => $option->optionKey, $constraints->options)
            : [];

        return new self(
            $setting->identity->key,
            $setting->label,
            $setting->description,
            $settingText,
            $isSettingEditable,
            $editor,
            $choiceKeys,
            $setting->source === SettingSource::Override,
        );
    }
}

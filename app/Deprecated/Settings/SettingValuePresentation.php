<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\SettingData;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Enums\SettingType;
use Spatie\LaravelData\Optional;

/**
 * A setting's value as text a form holds: the configured one when it has one, else its default. A setting whose stored
 * value is invalid, or whose kind the form does not edit, has none.
 *
 * @deprecated
 */
final class SettingValuePresentation
{
    public static function textOf(SettingData $setting): string|null
    {
        $value = $setting->configured instanceof Optional ? $setting->default : $setting->configured;

        return $value->formText();
    }

    /**
     * Whether the form edits this kind of setting: text, on or off, whole numbers and choices.
     */
    public static function isEditable(SettingData $setting): bool
    {
        return in_array($setting->type, [
            SettingType::String,
            SettingType::Boolean,
            SettingType::Integer,
            SettingType::Decimal,
        ], true)
            || $setting->default instanceof StringChoiceValueData
            || $setting->default instanceof IntegerChoiceValueData;
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Settings;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Data\IntegerChoiceConstraintsData;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\SettingData;
use App\Deprecated\Settings\Data\StringChoiceConstraintsData;
use App\Deprecated\Settings\Data\StringChoiceOptionData;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Enums\SettingSource;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\SettingValuePresentation;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting as the Settings page edits it: its key and words, its value as text, how it is edited (a choice, on or
 * off, or text) and whether the owner changed it from its default.
 *
 * @deprecated
 */
#[TypeScript]
final class SettingItemView extends Data
{
    /**
     * @param  list<StringChoiceOptionData>  $options
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string|null $description,
        public readonly string|null $text,
        public readonly bool $isEditable,
        public readonly string $editor,
        #[DataCollectionOf(StringChoiceOptionData::class)]
        public readonly array $options,
        public readonly bool $isChanged,
    ) {}

    public static function fromSetting(SettingData $setting): self
    {
        $default = $setting->default;
        $isChoice = $default instanceof StringChoiceValueData || $default instanceof IntegerChoiceValueData;
        $constraints = $setting->constraints;

        $settingText = SettingValuePresentation::textOf($setting);
        $isSettingEditable = SettingValuePresentation::isEditable($setting);

        $editor = match (true) {
            $isChoice => 'choice',
            $setting->type === SettingType::Boolean => 'toggle',
            default => 'text',
        };

        $choiceOptions = self::choiceOptions($constraints);

        return new self(
            $setting->identity->key,
            $setting->label,
            $setting->description,
            $settingText,
            $isSettingEditable,
            $editor,
            $choiceOptions,
            $setting->source === SettingSource::Override,
        );
    }

    /**
     * The options of a choice as the form sends them back; none for any other setting.
     *
     * @return list<StringChoiceOptionData>
     */
    private static function choiceOptions(CatalogueConstraint|Optional $constraints): array
    {
        if (self::isIntegerChoiceConstraintsData($constraints)) {
            return array_map(StringChoiceOptionData::textOption(...), $constraints->options);
        }

        if (self::isStringChoiceConstraintsData($constraints)) {
            return $constraints->options;
        }

        return [];
    }

    /** @phpstan-assert-if-true IntegerChoiceConstraintsData $constraints */
    private static function isIntegerChoiceConstraintsData(
        CatalogueConstraint|Optional $constraints,
    ): bool {
        return $constraints instanceof IntegerChoiceConstraintsData;
    }

    /** @phpstan-assert-if-true StringChoiceConstraintsData $constraints */
    private static function isStringChoiceConstraintsData(
        CatalogueConstraint|Optional $constraints,
    ): bool {
        return $constraints instanceof StringChoiceConstraintsData;
    }
}

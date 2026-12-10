<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Contracts\CatalogueValue;
use App\Deprecated\Settings\Data\IntegerChoiceConstraintsData;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\StringChoiceConstraintsData;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Dtos\Choice;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use BackedEnum;

/**
 * The options of a choice setting in declaration order, checked once: not empty, at most MOST options, every value of
 * the default's type, no value twice (compared exactly, so '01' and '1' differ), whole numbers within the exact range,
 * and the default among them.
 *
 * @template-covariant TValue of string|int
 *
 * @deprecated
 */
final readonly class ChoiceOptionList
{
    public const int MOST = 500;

    /**
     * @param  list<Choice<TValue>>  $options
     */
    private function __construct(public array $options) {}

    /**
     * @template TOption of string|int
     *
     * @param  list<Choice<TOption>>  $options
     * @param  TOption  $default
     * @return self<TOption>
     *
     * @throws SettingDeclarationInvalid
     */
    public static function validate(string $key, array $options, string|int $default): self
    {
        if (self::hasInvalidOptionCount($options)) {
            throw SettingDeclarationInvalid::badOptionCount($key, self::MOST);
        }

        self::assertDistinctOptions($key, $options, $default);

        $checked = new self($options);

        if (! $checked->contains($default)) {
            throw SettingDeclarationInvalid::defaultNotAnOption($key);
        }

        return $checked;
    }

    /**
     * Whether one option has exactly this value.
     */
    public function contains(string|int $optionKey): bool
    {
        foreach ($this->options as $option) {
            if ($this->hasRequestedKey($option, $optionKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A choice value as the catalogue shows it: a whole-number choice or a text choice.
     */
    public static function valueData(string|bool|int|Decimal|BackedEnum $optionKey): CatalogueValue
    {
        if (self::isOptionKeyInteger($optionKey)) {
            return IntegerChoiceValueData::from(['value' => $optionKey]);
        }

        return StringChoiceValueData::from(['value' => $optionKey]);
    }

    /**
     * The options as the catalogue shows them, each with its value and label.
     *
     * @param  list<Choice<string|int>>  $options
     */
    public static function constraintsData(array $options): CatalogueConstraint
    {
        if (self::hasIntegerOptions($options)) {
            return IntegerChoiceConstraintsData::from(['options' => $options]);
        }

        return StringChoiceConstraintsData::from(['options' => $options]);
    }

    /** @param list<Choice<string|int>> $options */
    private static function assertDistinctOptions(string $key, array $options, string|int $default): void
    {
        $optionCatalogue = [];

        foreach ($options as $option) {
            if (self::hasDifferentKeyTypeFromDefault($option, $default)) {
                throw SettingDeclarationInvalid::mixedOptionTypes($key);
            }

            if (self::hasKeyOutsideIntegerRange($option)) {
                throw SettingDeclarationInvalid::badBounds($key);
            }

            if (self::hasDuplicateOption($option, $optionCatalogue)) {
                throw SettingDeclarationInvalid::optionTwice($key);
            }

            $optionCatalogue[] = $option->optionKey;
        }
    }

    /** @phpstan-assert-if-true int $optionKey */
    private static function isOptionKeyInteger(string|bool|int|Decimal|BackedEnum $optionKey): bool
    {
        return is_int($optionKey);
    }

    /** @param  \App\Settings\Dtos\Choice<*>  $option */
    private function hasRequestedKey(Choice $option, int|string $optionKey): bool
    {
        return $option->optionKey === $optionKey;
    }

    /**
     * @param  array<array-key, mixed>  $options
     *
     * @phpstan-assert-if-false !=array{} $options
     */
    private static function hasInvalidOptionCount(array $options): bool
    {
        return $options === [] || count($options) > self::MOST;
    }

    /** @param  array<array-key, mixed>  $options */
    private static function hasIntegerOptions(array $options): bool
    {
        return is_int($options[0]->optionKey);
    }

    /** @param  \App\Settings\Dtos\Choice<*>  $option */
    private static function hasDifferentKeyTypeFromDefault(Choice $option, int|string $default): bool
    {
        return get_debug_type($option->optionKey) !== get_debug_type($default);
    }

    /** @param  \App\Settings\Dtos\Choice<*>  $option */
    private static function hasKeyOutsideIntegerRange(Choice $option): bool
    {
        return is_int($option->optionKey)
            && ($option->optionKey < IntegerSetting::SMALLEST || $option->optionKey > IntegerSetting::LARGEST);
    }

    /**
     * @param  \App\Settings\Dtos\Choice<*>  $option
     * @param  array<array-key, mixed>  $catalogue
     */
    private static function hasDuplicateOption(Choice $option, array $catalogue): bool
    {
        return in_array($option->optionKey, $catalogue, true);
    }
}

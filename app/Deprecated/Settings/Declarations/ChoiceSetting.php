<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Declarations;

use App\Deprecated\Settings\ChoiceOptionList;
use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Contracts\CatalogueValue;
use App\Deprecated\Settings\Contracts\OptionSetting;
use App\Deprecated\Settings\Dtos\Choice;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\SettingKey;
use App\Deprecated\Settings\Storage\EncodedValue;
use BackedEnum;
use Spatie\LaravelData\Optional;

/**
 * A setting that holds one of a fixed list of options, in the order declared; every option and the default are all
 * text or all whole numbers.
 *
 * @template-covariant TValue of string|int
 *
 * @deprecated
 */
final readonly class ChoiceSetting implements OptionSetting
{
    /**
     * @param  TValue  $defaultValue
     * @param  ChoiceOptionList<TValue>  $options
     */
    private function __construct(
        public string $key,
        public string $label,
        public string|int $defaultValue,
        public ChoiceOptionList $options,
        public string|null $description = null,
    ) {}

    /**
     * @template TOption of string|int
     *
     * @param  TOption  $default
     * @param  list<Choice<TOption>>  $options
     * @return self<TOption>
     *
     * @throws SettingDeclarationInvalid
     */
    public static function make(
        string $key,
        string $label,
        string|int $default,
        array $options,
        string|null $description = null,
    ): self {
        SettingKey::assertValidDeclaration($key, $label);

        return new self($key, $label, $default, ChoiceOptionList::validate($key, $options, $default), $description);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function label(): string
    {
        return $this->label;
    }

    /**
     * The sentence the settings page shows under the label; null when the label says it all.
     */
    public function description(): string|null
    {
        return $this->description;
    }

    public function type(): SettingType
    {
        return SettingType::Choice;
    }

    /**
     * @return list<Choice<TValue>>
     */
    public function options(): array
    {
        return $this->options->options;
    }

    /**
     * Whether a value is exactly one of the options; a value of the other type never is.
     */
    public function accepts(string|int $input): bool
    {
        return $this->options->contains($input);
    }

    public function isEnabledByDefault(): string|int
    {
        return $this->defaultValue;
    }

    public function valueDecodedBy(SettingCodec $codec, string $owner, EncodedValue $input): string|int
    {
        return $codec->decodeChoice($owner, $this, $input);
    }

    public function catalogueValue(string|bool|int|Decimal|BackedEnum $input): CatalogueValue
    {
        return ChoiceOptionList::valueData($input);
    }

    public function catalogueConstraints(): CatalogueConstraint|Optional
    {
        return ChoiceOptionList::constraintsData($this->options());
    }
}

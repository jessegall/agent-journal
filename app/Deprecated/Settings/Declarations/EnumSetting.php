<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Declarations;

use App\Deprecated\Actors\Contracts\ChoiceLabel;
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
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * A setting that holds one case of a backed enum; its options are the cases in order, labelled by the enum when it
 * names them and by the case name otherwise.
 *
 * @template TEnum of BackedEnum
 *
 * @deprecated
 */
final readonly class EnumSetting implements OptionSetting
{
    /**
     * @param  class-string<TEnum>  $enum
     * @param  TEnum  $defaultValue
     * @param  ChoiceOptionList<string|int>  $options
     */
    private function __construct(
        public string $key,
        public string $label,
        public string $enum,
        public BackedEnum $defaultValue,
        public SettingType $backing,
        public ChoiceOptionList $options,
        public string|null $description = null,
    ) {}

    /**
     * @template TCase of BackedEnum
     *
     * @param  class-string<TCase>  $enum
     * @param  TCase  $default
     * @return self<TCase>
     *
     * @throws SettingDeclarationInvalid
     */
    public static function make(
        string $key,
        string $label,
        string $enum,
        BackedEnum $default,
        string|null $description = null,
    ): self {
        SettingKey::assertValidDeclaration($key, $label);

        $backing = self::backingFor($key, $enum, $default);

        $options = array_map(fn (BackedEnum $case) => self::choiceOf($case), $enum::cases());

        $validation = ChoiceOptionList::validate($key, $options, $default->value);

        return new self(
            $key,
            $label,
            $enum,
            $default,
            $backing,
            $validation,
            $description,
        );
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
     * @return list<Choice<string|int>>
     */
    public function options(): array
    {
        return $this->options->options;
    }

    /**
     * Whether a value is exactly the backing value of one of the cases.
     */
    public function accepts(string|int $input): bool
    {
        return $this->options->contains($input);
    }

    /**
     * The case a stored backing value names, or null when the enum no longer has it.
     *
     * @return TEnum|null
     */
    public function caseOf(string|int $input): BackedEnum|null
    {
        return ($this->enum)::tryFrom($input);
    }

    /**
     * @return Choice<string|int>
     */
    private static function choiceOf(BackedEnum $case): Choice
    {
        return Choice::make($case->value, self::caseLabel($case));
    }

    public function isEnabledByDefault(): BackedEnum
    {
        return $this->defaultValue;
    }

    public function valueDecodedBy(SettingCodec $codec, string $owner, EncodedValue $input): BackedEnum
    {
        return $codec->decodeEnum($owner, $this, $input);
    }

    public function catalogueValue(string|bool|int|Decimal|BackedEnum $input): CatalogueValue
    {
        return ChoiceOptionList::valueData($input instanceof BackedEnum ? $input->value : $input);
    }

    public function catalogueConstraints(): CatalogueConstraint|Optional
    {
        return ChoiceOptionList::constraintsData($this->options());
    }

    private static function caseLabel(BackedEnum $case): string
    {
        if (self::isChoiceLabel($case)) {
            return $case->label();
        }

        return Str::headline($case->name);
    }

    /** @param class-string<BackedEnum> $enum */
    private static function backingFor(string $key, string $enum, BackedEnum $default): SettingType
    {
        $type = Reflector::of($enum);

        if ($type->backingType()->isEmpty()) {
            throw SettingDeclarationInvalid::notABackedEnum($key);
        }

        if ($type->asInstance($default)->isEmpty()) {
            throw SettingDeclarationInvalid::defaultNotAnOption($key);
        }

        if (self::hasIntegerBacking($type)) {
            return SettingType::Integer;
        }

        return SettingType::String;
    }

    /** @phpstan-assert-if-true ChoiceLabel $case */
    private static function isChoiceLabel(BackedEnum $case): bool
    {
        return $case instanceof ChoiceLabel;
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $type */
    private static function hasIntegerBacking(Reflector $type): bool
    {
        return $type->backingType()->get() === 'int';
    }
}

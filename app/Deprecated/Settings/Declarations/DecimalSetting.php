<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Declarations;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Contracts\CatalogueValue;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Data\DecimalConstraintsData;
use App\Deprecated\Settings\Data\DecimalValueData;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Exceptions\DecimalInvalid;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\SettingKey;
use App\Deprecated\Settings\Storage\EncodedValue;
use BackedEnum;
use Spatie\LaravelData\Optional;

/**
 * An exact decimal setting with a fixed number of digits and fractional digits, and optional bounds. A value with
 * more fractional digits is refused, never rounded.
 *
 * @deprecated
 */
final readonly class DecimalSetting implements Setting
{
    public const int MOST_DIGITS = 30;

    public const int MOST_FRACTIONAL_DIGITS = 12;

    /**
     * @param  int<1, max>  $precision
     * @param  int<0, max>  $scale
     */
    private function __construct(
        public string $key,
        public string $label,
        public Decimal $defaultValue,
        public int $precision,
        public int $scale,
        public Decimal|null $minimum = null,
        public Decimal|null $maximum = null,
        public string|null $description = null,
    ) {}

    /**
     * @throws SettingDeclarationInvalid
     */
    public static function make(
        string $key,
        string $label,
        Decimal $default,
        int $precision,
        int $scale,
        Decimal|null $minimum = null,
        Decimal|null $maximum = null,
        string|null $description = null,
    ): self {
        SettingKey::assertValidDeclaration($key, $label);

        if (self::hasInvalidPrecisionOrScale($precision, $scale)) {
            throw SettingDeclarationInvalid::badDigits($key, self::MOST_DIGITS, self::MOST_FRACTIONAL_DIGITS);
        }

        if (self::hasReversedBounds($minimum, $maximum)) {
            throw SettingDeclarationInvalid::badBounds($key);
        }

        $setting = new self($key, $label, $default, $precision, $scale, $minimum, $maximum, $description);

        $normalisedDefault = $setting->checkedDefault($default);

        return new self($key, $label, $normalisedDefault, $precision, $scale, $minimum, $maximum, $description);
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
        return SettingType::Decimal;
    }

    /**
     * The value written at this setting's scale, refused when it has more fractional digits, more digits than the
     * precision allows, or lies outside the bounds.
     *
     * @throws DecimalInvalid
     */
    public function normalised(Decimal $input): Decimal
    {
        $scaled = $input->toScale($this->scale);

        if ($this->exceedsPrecision($scaled)) {
            throw DecimalInvalid::tooManyDigits($this->precision);
        }

        if ($this->isOutsideBounds($scaled)) {
            throw DecimalInvalid::outOfBounds();
        }

        return $scaled;
    }

    public function isEnabledByDefault(): Decimal
    {
        return $this->defaultValue;
    }

    public function valueDecodedBy(SettingCodec $codec, string $owner, EncodedValue $input): Decimal
    {
        return $codec->decodeDecimal($owner, $this, $input);
    }

    public function catalogueValue(string|bool|int|Decimal|BackedEnum $input): CatalogueValue
    {
        return DecimalValueData::from(['value' => $input instanceof Decimal ? $input->text : $input]);
    }

    public function catalogueConstraints(): CatalogueConstraint|Optional
    {
        $limits = [
            'precision' => $this->precision,
            'scale' => $this->scale,
            'minimum' => $this->minimum?->text,
            'maximum' => $this->maximum?->text,
        ];

        return DecimalConstraintsData::from(array_filter($limits, fn (int|string|null $limit = null) => $limit !== null));
    }

    private function checkedDefault(Decimal $default): Decimal
    {
        try {
            return $this->normalised($default);
        } catch (DecimalInvalid $cause) {
            throw SettingDeclarationInvalid::defaultOutOfBounds($this->key, previous: $cause);
        }
    }

    private function exceedsPrecision(Decimal $scaled): bool
    {
        return $scaled->precision() > $this->precision;
    }

    /**
     * @phpstan-assert-if-false =positive-int $precision
     * @phpstan-assert-if-false =non-negative-int $scale
     */
    private static function hasInvalidPrecisionOrScale(int $precision, int $scale): bool
    {
        return $precision < 1
            || $precision > self::MOST_DIGITS
            || $scale < 0
            || $scale > self::MOST_FRACTIONAL_DIGITS
            || $scale > $precision;
    }

    /**
     * @phpstan-assert-if-true !=null $minimum
     * @phpstan-assert-if-true !=null $maximum
     */
    private static function hasReversedBounds(
        Decimal|null $minimum = null,
        Decimal|null $maximum = null,
    ): bool {
        return $minimum !== null && $maximum !== null && $minimum->isGreaterThan($maximum);
    }

    private function isOutsideBounds(Decimal $scaled): bool
    {
        return $this->minimum !== null
            && $scaled->isLessThan($this->minimum)
            || $this->maximum !== null
            && $scaled->isGreaterThan($this->maximum);
    }
}

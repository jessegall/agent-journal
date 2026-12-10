<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Declarations;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Contracts\CatalogueValue;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Data\StringConstraintsData;
use App\Deprecated\Settings\Data\StringValueData;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\SettingKey;
use App\Deprecated\Settings\Storage\EncodedValue;
use BackedEnum;
use Spatie\LaravelData\Optional;

/**
 * A text setting: its default and the shortest and longest value it accepts, in UTF-8 bytes, never above LONGEST.
 *
 * @deprecated
 */
final readonly class StringSetting implements Setting
{
    public const int LONGEST = 16384;

    private function __construct(
        public string $key,
        public string $label,
        public string $defaultValue,
        public int $minimumLength,
        public int $maximumLength,
        public string|null $description = null,
    ) {}

    /**
     * @throws SettingDeclarationInvalid
     */
    public static function make(
        string $key,
        string $label,
        string $default,
        int $minimumLength = 0,
        int $maximumLength = self::LONGEST,
        string|null $description = null,
    ): self {
        SettingKey::assertValidDeclaration($key, $label);

        if (self::hasInvalidLengthRange($minimumLength, $maximumLength)) {
            throw SettingDeclarationInvalid::badLengths($key, self::LONGEST);
        }

        $setting = new self($key, $label, $default, $minimumLength, $maximumLength, $description);

        if (! $setting->accepts($default)) {
            throw SettingDeclarationInvalid::defaultOutOfBounds($key);
        }

        return $setting;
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
        return SettingType::String;
    }

    /**
     * Whether a value is valid UTF-8 and within this setting's lengths.
     */
    public function accepts(string $input): bool
    {
        return mb_check_encoding(
            $input,
            'UTF-8',
        ) && strlen($input) >= $this->minimumLength && strlen($input) <= $this->maximumLength;
    }

    public function isEnabledByDefault(): string
    {
        return $this->defaultValue;
    }

    public function valueDecodedBy(SettingCodec $codec, string $owner, EncodedValue $input): string
    {
        return $codec->decodeString($owner, $this, $input);
    }

    public function catalogueValue(string|bool|int|Decimal|BackedEnum $input): CatalogueValue
    {
        return StringValueData::from(['value' => $input]);
    }

    public function catalogueConstraints(): CatalogueConstraint|Optional
    {
        return StringConstraintsData::from(
            ['minimumLength' => $this->minimumLength, 'maximumLength' => $this->maximumLength],
        );
    }

    private static function hasInvalidLengthRange(int $minimumLength, int $maximumLength): bool
    {
        return $minimumLength < 0 || $maximumLength > self::LONGEST || $minimumLength > $maximumLength;
    }
}

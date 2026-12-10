<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Declarations;

use App\Deprecated\Settings\Contracts\CatalogueConstraint;
use App\Deprecated\Settings\Contracts\CatalogueValue;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Data\BooleanValueData;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\SettingKey;
use App\Deprecated\Settings\Storage\EncodedValue;
use BackedEnum;
use Spatie\LaravelData\Optional;

/**
 * A setting that is on or off.
 *
 * @deprecated
 */
final readonly class BooleanSetting implements Setting
{
    private function __construct(
        public string $key,
        public string $label,
        public bool $isDefault,
        public string|null $description = null,
    ) {}

    /**
     * @throws SettingDeclarationInvalid
     */
    public static function make(string $key, string $label, bool $isDefault, string|null $description = null): self
    {
        SettingKey::assertValidDeclaration($key, $label);

        return new self($key, $label, $isDefault, $description);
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
        return SettingType::Boolean;
    }

    public function isEnabledByDefault(): bool
    {
        return $this->isDefault;
    }

    public function valueDecodedBy(SettingCodec $codec, string $owner, EncodedValue $input): bool
    {
        return $codec->decodeBoolean($owner, $this, $input);
    }

    public function catalogueValue(string|bool|int|Decimal|BackedEnum $input): CatalogueValue
    {
        return BooleanValueData::from(['value' => $input]);
    }

    public function catalogueConstraints(): CatalogueConstraint|Optional
    {
        return Optional::create();
    }
}

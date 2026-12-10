<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use App\Deprecated\Settings\Enums\SettingAvailability;
use App\Deprecated\Settings\Enums\SettingSource;
use App\Deprecated\Settings\Enums\SettingType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Settings\Data\SettingIdentityData;
use App\Deprecated\Settings\Data\StringValueData;
use App\Deprecated\Settings\Data\BooleanValueData;
use App\Deprecated\Settings\Data\IntegerValueData;
use App\Deprecated\Settings\Data\DecimalValueData;
use App\Deprecated\Settings\Data\StringChoiceValueData;
use App\Deprecated\Settings\Data\IntegerChoiceValueData;
use App\Deprecated\Settings\Data\StringConstraintsData;
use App\Deprecated\Settings\Data\IntegerConstraintsData;
use App\Deprecated\Settings\Data\DecimalConstraintsData;
use App\Deprecated\Settings\Data\StringChoiceConstraintsData;
use App\Deprecated\Settings\Data\IntegerChoiceConstraintsData;
use App\Deprecated\Settings\Data\InvalidValueData;

/**
 * One setting as its owner inspects it: what it is, what it accepts, its default, and its stored value when it has
 * one. A stored value it does not accept shows as invalid, never as the stored content. A boolean setting has no
 * constraints.
 *
 * @deprecated
 */
#[TypeScript]
final class SettingData extends Data
{
    public function __construct(
        public readonly SettingIdentityData $identity,
        public readonly string $label,
        public readonly SettingType $type,
        public readonly SettingSource $source,
        public readonly SettingAvailability $availability,
        public readonly StringValueData
            |BooleanValueData
            |IntegerValueData
            |DecimalValueData
            |StringChoiceValueData
            |IntegerChoiceValueData $default,
        public readonly StringConstraintsData
            |IntegerConstraintsData
            |DecimalConstraintsData
            |StringChoiceConstraintsData
            |IntegerChoiceConstraintsData
            |Optional $constraints = new Optional(),
        public readonly StringValueData
            |BooleanValueData
            |IntegerValueData
            |DecimalValueData
            |StringChoiceValueData
            |IntegerChoiceValueData
            |InvalidValueData
            |Optional $configured = new Optional(),
        public readonly string|null $description = null,
    ) {}
}

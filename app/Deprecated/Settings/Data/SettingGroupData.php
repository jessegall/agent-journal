<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Settings\Data\SettingIdentityData;
use App\Deprecated\Settings\Data\PlainGroupAvailabilityData;
use App\Deprecated\Settings\Data\ToggleGroupAvailabilityData;
use App\Deprecated\Settings\Data\SettingData;

/**
 * One group of settings in declaration order, with its availability.
 *
 * @deprecated
 */
#[TypeScript]
final class SettingGroupData extends Data
{
    /**
     * @param  list<SettingData>  $settings
     */
    public function __construct(
        public readonly SettingIdentityData $identity,
        public readonly string $label,
        public readonly PlainGroupAvailabilityData|ToggleGroupAvailabilityData $availability,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
        public readonly string|null $description = null,
    ) {}
}

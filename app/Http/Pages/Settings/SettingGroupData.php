<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Data\SettingData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of the settings page: the settings of one part of the journal under its name.
 */
#[TypeScript]
final class SettingGroupData extends Data
{
    /**
     * @param  list<SettingData>  $settings
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
    ) {}
}

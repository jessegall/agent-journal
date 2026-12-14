<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Data\SettingData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of the settings page: the settings of one part of the journal under its name.
 */
#[TypeScript]
final class SettingGroupData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<SettingData>  $settings
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
    ) {}
}

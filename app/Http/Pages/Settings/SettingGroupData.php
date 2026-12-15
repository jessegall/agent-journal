<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Data\SettingData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of the settings page: the settings of one subject, under its name and a line on what they change.
 */
#[TypeScript]
final class SettingGroupData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  string  $line
     * @param  list<SettingData>  $settings
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
    ) {}
}

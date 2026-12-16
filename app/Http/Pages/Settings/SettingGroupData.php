<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Settings\Data\SettingData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of the settings page: the settings of one subject, under its name and a line on what they change, with
 * the small label above its settings where the section shows more than its settings.
 */
#[TypeScript]
final class SettingGroupData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  string  $line
     * @param  list<SettingData>  $settings
     * @param  Option<string>  $settingsLabel
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $settingsLabel,
    ) {}
}

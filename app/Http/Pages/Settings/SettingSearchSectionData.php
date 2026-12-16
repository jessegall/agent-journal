<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Data\SettingData;
use App\Http\Data\DomainSwitchData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of the settings as the search in the header finds it: its name, whether it is the journal's own or a
 * domain, its address, its settings and, for a domain, its switch.
 */
#[TypeScript]
final class SettingSearchSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $groupLabel
     * @param  string  $href
     * @param  list<SettingData>  $settings
     * @param  DomainSwitchData|Optional  $domainSwitch  the switch of the domain; left out for a section of the journal
     */
    public function __construct(
        public readonly string $title,
        public readonly string $groupLabel,
        public readonly string $href,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
        public readonly DomainSwitchData|Optional $domainSwitch = new Optional(),
    ) {}
}

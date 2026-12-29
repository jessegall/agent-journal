<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Domains\NavigationMark;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A row of the sidebar that opens one record, or the page with all of them, with the rows that fold open under it.
 */
#[TypeScript]
final class NavigationRowData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $url
     * @param  Option<int>  $count
     * @param  list<NavigationRowData>  $rows
     * @param  Option<NavigationMark>  $mark
     * @param  Option<string>  $hint
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $url,
        public readonly Option $count = new None(),
        #[DataCollectionOf(self::class)]
        public readonly array $rows = [],
        public readonly Option $mark = new None(),
        public readonly Option $hint = new None(),
    ) {}
}

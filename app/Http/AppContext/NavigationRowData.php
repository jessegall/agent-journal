<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A row of the sidebar that opens one record, or the page with all of them.
 */
#[TypeScript]
final class NavigationRowData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $url
     * @param  Option<int>  $count
     */
    public function __construct(
        public readonly string $label,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $url,
        public readonly Option $count = new None(),
    ) {}
}

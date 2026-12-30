<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One entry of the side navigation: its label and icon, the address it opens, and the group or the section it stands in.
 */
#[TypeScript]
final class NavigationItemData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  list<NavigationItemData>  $children
     * @param  bool  $isAtBottom
     * @param  bool  $isCounted
     * @param  bool  $isInSidebar
     * @param  Icon|ExtensionIcon  $icon
     * @param  string  $url  the address its pages stand under
     * @param  string  $entryUrl  where a press on it leads, such as the chat opened last
     * @param  string  $group
     * @param  non-empty-list<string>  $addresses  every address its pages stand under, its own first
     * @param  list<string>  $words  other words the page is found by
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[DataCollectionOf(NavigationItemData::class)]
        public readonly array $children,
        public readonly bool $isAtBottom,
        public readonly bool $isCounted,
        public readonly bool $isInSidebar,
        public readonly Icon|ExtensionIcon $icon,
        public readonly string $url,
        public readonly string $entryUrl,
        public readonly string $group,
        #[Hidden]
        public readonly array $addresses,
        #[Hidden]
        public readonly array $words,
    ) {}
}

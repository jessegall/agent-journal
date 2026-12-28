<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Search\SearchHit;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\RecordMenu;
use App\Http\Support\SafeMarkdown;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record the search palette lists: its reference, its title, a line about it when it has one and its address.
 */
#[TypeScript]
final class SearchResultData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  string  $address
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly Option $line,
        public readonly string $address,
        public readonly Option $contextMenu,
    ) {}

    /**
     * The result that shows a search hit.
     */
    public static function fromHit(SearchHit $hit): self
    {
        return self::from([
            'key' => $hit->record->toText(),
            'title' => SafeMarkdown::plainTextOf($hit->title),
            'line' => $hit->line,
            'address' => $hit->address,
            'contextMenu' => RecordMenu::referenceTo($hit->record),
        ]);
    }
}

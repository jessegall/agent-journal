<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\RecordMenu;
use App\Http\Support\SafeMarkdown;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record the search palette lists: its reference, what it is, its title, a line about it when it has one and its
 * address.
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
     * @param  Option<Icon|ExtensionIcon>  $icon
     * @param  Option<string>  $sort  the word for what it is, such as Task
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly Option $line,
        public readonly string $address,
        public readonly Option $contextMenu,
        public readonly Option $icon = new None(),
        public readonly Option $sort = new None(),
        public readonly bool $isNaming = false,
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
            'isNaming' => $hit->isNaming,
            'contextMenu' => RecordMenu::referenceTo($hit->record),
            'icon' => $hit->foundAs->map(static fn (FoundAs $found): Icon|ExtensionIcon => $found->icon),
            'sort' => $hit->foundAs->map(static fn (FoundAs $found): string => __(self::wordOf($hit, $found))),
        ]);
    }

    /**
     * The text that names the hit, the one for a part when only a part of the record holds the words.
     */
    private static function wordOf(SearchHit $hit, FoundAs $found): string
    {
        if ($hit->isNamed || $hit->partCount === 0) {
            return $found->word;
        }

        return $found->partWord->getOrElse($found->word);
    }
}

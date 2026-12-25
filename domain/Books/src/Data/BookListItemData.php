<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One book in the list, with how far it is and who works on it.
 */
#[TypeScript]
final class BookListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Icon  $icon
     * @param  Option<string>  $href
     * @param  BookFactsData  $facts
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Icon $icon,
        Option $href,
        public readonly BookFactsData $facts,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: $icon, href: $href);
    }

    /**
     * The item of the book with the facts.
     */
    public static function ofFacts(BookFactsData $facts): self
    {
        return self::from([
            'key' => $facts->id,
            'label' => $facts->title,
            'line' => $facts->summary,
            'icon' => Icon::Books,
            'href' => new Some($facts->href),
            'facts' => $facts,
        ]);
    }
}

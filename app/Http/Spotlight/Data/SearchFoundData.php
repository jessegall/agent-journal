<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One text inside a record that holds the words, as the search box shows it.
 */
#[TypeScript]
final class SearchFoundData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  string  $address
     * @param  string  $place  the title of the record it stands in
     * @param  Option<Icon|ExtensionIcon>  $placeIcon
     * @param  Option<SearchPersonData>  $writer
     * @param  Option<string>  $writtenAt
     * @param  string  $sentence  the text around the words
     * @param  list<string>  $words  the words to mark in it
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $key,
        public readonly string $address,
        public readonly string $place,
        public readonly Option $placeIcon,
        public readonly Option $writer,
        public readonly Option $writtenAt,
        public readonly string $sentence,
        public readonly array $words,
        public readonly Option $contextMenu,
    ) {}
}

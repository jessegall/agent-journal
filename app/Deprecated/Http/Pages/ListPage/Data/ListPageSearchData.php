<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list's search: its field's label (null when the search is made outside the page, so no field shows), the words
 * searched for, the address parameter that holds them, the parameters a new search clears, and what the list says
 * when nothing matches.
 *
 * @deprecated
 */
#[TypeScript]
final class ListPageSearchData extends Data
{
    /**
     * @param  list<string>  $clears
     */
    public function __construct(
        public readonly string|null $label,
        public readonly string $words,
        public readonly string $parameter,
        public readonly array $clears,
        public readonly string $noMatch,
        public readonly string $clearLabel,
    ) {}

    /**
     * A search field in the page's header.
     *
     * @param  list<string>  $clears
     */
    public static function field(string $label, string $words, string $parameter, array $clears = []): self
    {
        return new self($label, $words, $parameter, $clears, self::noMatchFor($words), 'Clear search');
    }

    /**
     * The words a search outside the page narrowed the list to, which the list offers to clear.
     *
     * @param  list<string>  $clears
     */
    public static function outside(string $words, string $parameter, array $clears = []): self
    {
        return new self(null, $words, $parameter, $clears, self::noMatchFor($words), 'Clear search');
    }

    private static function noMatchFor(string $words): string
    {
        return "Nothing matches \"{$words}\".";
    }
}

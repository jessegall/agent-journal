<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Search\SearchHit;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One record the search palette lists: its reference, its title, a line about it when it has one and its address.
 */
#[TypeScript]
final class SearchResultData extends JournalData
{
    /**
     * @param  Option<string>  $line
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $line,
        public readonly string $address,
    ) {}

    /**
     * The result that shows a search hit.
     */
    public static function fromHit(SearchHit $hit): self
    {
        return self::from([
            'key' => $hit->record->toText(),
            'title' => $hit->title,
            'line' => $hit->line,
            'address' => $hit->address,
        ]);
    }
}

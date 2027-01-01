<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An earlier version of a question as its card shows it, only to read.
 */
#[TypeScript]
final class EarlierVersionCardData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $label  its number, and whether it was refused
     * @param  list<ShownCardData>  $shows
     * @param  Option<string>  $reason
     * @param  Option<string>  $deniedBy  the line that says who refused it
     */
    public function __construct(
        public readonly int $number,
        public readonly string $label,
        #[DataCollectionOf(ShownCardData::class)]
        public readonly array $shows,
        public readonly Option $reason,
        public readonly Option $deniedBy,
    ) {}
}

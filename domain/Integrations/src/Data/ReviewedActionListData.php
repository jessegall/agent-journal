<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions of the review that hold the words searched for, as many as are shown at once, with how many there are.
 */
#[TypeScript]
final class ReviewedActionListData extends JournalData
{
    /**
     * @param  list<ReviewedActionItemData>  $items
     * @param  string  $line  how many hold the words, and how many of them are shown
     */
    public function __construct(
        #[DataCollectionOf(ReviewedActionItemData::class)]
        public readonly array $items,
        public readonly string $line,
    ) {}
}

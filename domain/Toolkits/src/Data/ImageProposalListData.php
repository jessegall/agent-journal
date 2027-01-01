<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The proposals of an image a user can still approve, a page at a time.
 */
#[TypeScript]
final class ImageProposalListData extends JournalData
{
    /**
     * @param  list<ImageProposalData>  $items
     * @param  Option<string>  $moreHref  the address that shows the next page too; none when all are shown
     */
    public function __construct(
        #[DataCollectionOf(ImageProposalData::class)]
        public readonly array $items,
        public readonly Option $moreHref,
    ) {}
}

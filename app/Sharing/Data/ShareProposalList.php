<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The current actor's share proposals and what became of them.
 */
final class ShareProposalList extends Data
{
    /**
     * @param  list<ShareProposalStatusData>  $proposals
     */
    public function __construct(
        #[DataCollectionOf(ShareProposalStatusData::class)]
        public readonly array $proposals,
    ) {}
}

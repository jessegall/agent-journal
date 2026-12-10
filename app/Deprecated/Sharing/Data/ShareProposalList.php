<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Models\Share;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\Sharing\Data\ShareProposalStatusData;

/**
 * The current actor's share proposals and what became of them.
 *
 * @deprecated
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

    /**
     * The proposals as number and state only: never a token, address or configuration.
     *
     * @param  Collection<int, Share>  $proposals
     */
    public static function of(Collection $proposals): self
    {
        $statuses = $proposals->map(static fn (Share $proposal) => $proposal->proposal_status)->values();

        return self::from(['proposals' => $statuses->all()]);
    }
}

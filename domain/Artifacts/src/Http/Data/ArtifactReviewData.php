<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where sharing of one version of an artifact stands, without anything that opens its link.
 */
#[TypeScript]
final class ArtifactReviewData extends JournalData
{
    /**
     * @param  Option<string>  $address  none while there is no public address
     * @param  Option<ArtifactLinkStateData>  $link  none while the artifact has no link
     * @param  int  $generation  what a change of the link names; 0 while it never had one
     * @param  int  $version  the version the page reviews
     * @param  string  $prepareHref  where a review is started
     * @param  string  $issueHref  where a link is made or replaced
     * @param  string  $endHref  where the link is ended
     * @param  Option<ReleaseReviewData>  $copy  the review that is open, or the person's last that made no copy
     * @param  Option<string>  $limitResetsAt  when a viewer limit that applies to this link resets
     * @param  bool  $isEndedByUpdate  whether an update ended the last link
     * @param  bool  $isOff  whether links are not turned on yet
     * @param  Option<string>  $turnOnHref  where they are turned on; none once on, or when this viewer cannot
     * @param  Option<string>  $offReason  why they cannot be turned on from here
     * @param  Option<string>  $tunnelAllowance  how much one link is read in 30 days, when a tunnel gives the address
     */
    public function __construct(
        public readonly Option $address,
        public readonly Option $link,
        public readonly int $generation,
        public readonly int $version,
        public readonly string $prepareHref,
        public readonly string $issueHref,
        public readonly string $endHref,
        public readonly Option $copy,
        public readonly Option $limitResetsAt,
        public readonly bool $isEndedByUpdate,
        public readonly bool $isOff,
        public readonly Option $turnOnHref,
        public readonly Option $offReason,
        public readonly Option $tunnelAllowance,
    ) {}
}

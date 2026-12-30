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
     * @param  Option<string>  $linkEndsAt  none while the artifact has no link
     * @param  int  $generation  what a change of the link names; 0 while it never had one
     * @param  int  $version  the version the page reviews
     * @param  string  $prepareHref  where a review is started
     * @param  Option<ReleaseReviewData>  $copy  the review that is open, or the person's last that made no copy
     * @param  Option<string>  $limitResetsAt  when a viewer limit that applies to this link resets
     * @param  bool  $isEndedByUpdate  whether an update ended the last link
     */
    public function __construct(
        public readonly Option $address,
        public readonly Option $linkEndsAt,
        public readonly int $generation,
        public readonly int $version,
        public readonly string $prepareHref,
        public readonly Option $copy,
        public readonly Option $limitResetsAt,
        public readonly bool $isEndedByUpdate,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where sharing of an artifact stands, without anything that opens its link.
 */
#[TypeScript]
final class ArtifactReviewData extends JournalData
{
    /**
     * @param  Option<string>  $address  none while there is no public address
     * @param  Option<string>  $linkEndsAt  none while the artifact has no link
     * @param  int  $generation  what a change of the link names; 0 while it never had one
     */
    public function __construct(
        public readonly Option $address,
        public readonly Option $linkEndsAt,
        public readonly int $generation,
    ) {}
}

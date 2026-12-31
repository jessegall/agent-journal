<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the link of an artifact stands, without anything that opens it.
 */
#[TypeScript]
final class ArtifactSharingData extends JournalData
{
    /**
     * @param  Option<string>  $address  none while there is no public address
     * @param  Option<ArtifactLinkStateData>  $link  none while the artifact has no link
     * @param  int  $generation  what a change of the link names; 0 while it never had one
     * @param  Option<string>  $limitResetsAt  when a viewer limit that applies to this link resets
     * @param  bool  $isEndedByUpdate  whether an update ended the last link
     * @param  bool  $isOff  whether links are not turned on yet
     * @param  bool  $canTurnOn  whether this viewer can turn them on now
     * @param  Option<string>  $offReason  why they cannot be turned on from here
     * @param  Option<string>  $tunnelAllowance  how much one link is read in 30 days, when a tunnel gives the address
     */
    public function __construct(
        public readonly Option $address,
        public readonly Option $link,
        public readonly int $generation,
        public readonly Option $limitResetsAt,
        public readonly bool $isEndedByUpdate,
        public readonly bool $isOff,
        public readonly bool $canTurnOn,
        public readonly Option $offReason,
        public readonly Option $tunnelAllowance,
    ) {}
}

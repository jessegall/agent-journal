<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Sharing\Support\Share\ShareLinkedCandidate;
use App\Deprecated\Support\IdList;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One linked record the owner may select in a preview: its title and published version, and whether the root's live
 * share already approves its link or it is not shared yet.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareCandidateData extends Data
{
    public function __construct(
        public readonly string $type,
        #[Ulid]
        public readonly string $id,
        public readonly string $title,
        public readonly string $publicationVersion,
        public readonly bool $isShared,
    ) {}

    /**
     * @param  string|list<string>  ...$approvedLinkIds
     */
    public static function fromCandidate(ShareLinkedCandidate $candidate, array|string ...$approvedLinkIds): self
    {
        $flatApprovedLinkIds = IdList::flatten($approvedLinkIds);

        $card = $candidate->card;

        $isShared = $candidate->isApprovedAmong($flatApprovedLinkIds);

        return new self(
            $card->record->type,
            $card->record->id,
            $card->title,
            $card->publicationVersion,
            $isShared,
        );
    }
}

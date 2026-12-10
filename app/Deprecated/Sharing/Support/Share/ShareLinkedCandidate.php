<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\ShareRecordCard;

/**
 * A linked record the owner may select for a share: its safe card, the record it is linked from and the link itself.
 * A link has no direction of meaning here; it is a linked candidate, never an attachment.
 *
 * @deprecated
 */
final readonly class ShareLinkedCandidate
{
    public function __construct(
        public ShareRecordCard $card,
        public RecordIdentity $source,
        public string $linkId,
    ) {}

    /**
     * The id of the record the candidate offers to share.
     */
    public function recordId(): string
    {
        return $this->card->record->id;
    }

    /**
     * Whether the candidate's record is one of these ids.
     *
     * @param  string|list<string>  ...$recordIds
     */
    public function isAmong(array|string ...$recordIds): bool
    {
        return IdList::contains($this->recordId(), ...$recordIds);
    }

    /**
     * Whether the candidate's link is one of these approved links.
     *
     * @param  string|list<string>  ...$ids
     */
    public function isApprovedAmong(array|string ...$ids): bool
    {
        return IdList::contains($this->linkId, ...$ids);
    }

    /**
     * This candidate as the owner selected it: the record, its link and its published version.
     */
    public function toSelectedTarget(): ShareSelectedTarget
    {
        return new ShareSelectedTarget($this->card->record, $this->linkId, $this->card->publicationVersion);
    }
}

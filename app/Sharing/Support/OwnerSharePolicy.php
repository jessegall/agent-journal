<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Access\Contracts\JournalAdmission;
use App\Access\Contracts\SharePolicy;
use App\Access\Exceptions\SharingNotAllowed;
use App\Actors\Contracts\Actor;
use App\Messages\Contracts\AdmittedRecipients;
use App\Sharing\Exceptions\UnknownShareRecordType;
use App\Sharing\Models\Share;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Data\RecordIdentity;

/**
 * Sharing's authority: the current configured owner, as Core's journal admission names them, manages every
 * share, and a share's grant holds only while the user who granted it is still that owner. Whether a record may be
 * disclosed is asked of the record's own provider.
 */
final readonly class OwnerSharePolicy implements SharePolicy
{
    public function __construct(
        private JournalAdmission $admission,
        private AdmittedRecipients $recipients,
        private ShareRecordRegistry $records,
    ) {}

    public function canManage(Actor $actor): bool
    {
        return $this->admission->admits($actor);
    }

    /**
     * @throws SharingNotAllowed
     */
    public function assertManager(Actor $actor): void
    {
        if (! $this->canManage($actor)) {
            throw SharingNotAllowed::forActor($actor);
        }
    }

    /**
     * Whether the share's grant still holds: false for a proposal, and false once the owner who granted it is no
     * longer the configured owner.
     */
    public function grantHolds(Share $share): bool
    {
        return $share->isGrantedByOneOf($this->recipients->userIds());
    }

    /**
     * @throws UnknownShareRecordType
     */
    public function canDisclose(RecordIdentity $record): bool
    {
        return $this->records->provider($record->type)->canDisclose($record);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use App\Support\ShareRecordCard;
use App\Support\ShareRecordEligibility;
use App\Support\ShareRelationRequest;
use App\Support\ShareSelection;
use App\Support\ShareTargetRequest;

/**
 * Comments as share records: they advertise only the parent-bound capability, so a share reaches a comment through
 * its parent's provider alone. On their own they are never a root, never a linked target and never read.
 */
final readonly class CommentShareProvider implements ShareRecordProvider
{
    public const string CAPABILITY = 'share-comment';

    public function canDisclose(RecordIdentity $record): bool
    {
        return false;
    }

    /**
     * A comment is never a share's root: its parent's provider reads it.
     *
     * @throws RecordUnavailable
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        throw RecordUnavailable::forActor($record);
    }

    /**
     * @throws RecordUnavailable
     */
    public function preview(ShareSelection $selection, ShareBudget $budget): ShareRecordCard
    {
        throw RecordUnavailable::forActor($selection->root);
    }

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordEligibility
    {
        return new ShareRecordEligibility([], $read->targets, null);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordEligibility
    {
        return new ShareRecordEligibility([], [], null);
    }

    /**
     * @throws RecordUnavailable
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        throw RecordUnavailable::forActor($read->record);
    }
}

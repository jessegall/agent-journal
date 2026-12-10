<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Contracts\ShareBudget;
use App\Deprecated\Records\Contracts\ShareRecordProvider;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareContentRequest;
use App\Deprecated\Support\SharedContent;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Support\ShareRecordPage;
use App\Deprecated\Support\ShareRelationRequest;
use App\Deprecated\Support\ShareSelection;
use App\Deprecated\Support\ShareTargetRequest;

/**
 * Comments as share records: they advertise only the parent-bound capability, so a share reaches a comment through
 * its parent's provider alone. On their own they are never a root, never a linked target and never read.
 *
 * @deprecated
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

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], $read->targets);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], []);
    }

    /**
     * @throws RecordUnavailable
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        throw RecordUnavailable::forActor($read->record);
    }
}

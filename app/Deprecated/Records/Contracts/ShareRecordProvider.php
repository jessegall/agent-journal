<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareContentRequest;
use App\Deprecated\Support\SharedContent;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Support\ShareRecordPage;
use App\Deprecated\Support\ShareRelationRequest;
use App\Deprecated\Support\ShareSelection;
use App\Deprecated\Support\ShareTargetRequest;
use App\Deprecated\Records\Contracts\ShareBudget;

/**
 * What the owner of a shareable record type answers for sharing, through its own public-disclosure queries: the
 * preview of a root, batches of linked targets, pages of owned children and published content. Core runs each call
 * inside the budget it hands over; the provider charges the bytes and records it loads.
 *
 * @deprecated
 */
interface ShareRecordProvider
{
    /**
     * Whether the record may be disclosed publicly now, by this record type's own policy.
     */
    public function canDisclose(RecordIdentity $record): bool;

    /**
     * The project the record belongs to, or Global; a share's walk from it reads only what that owner reaches.
     *
     * @throws RecordUnavailable when the record is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner;

    /**
     * The root's card for the owner's preview; Core adds the linked candidates it finds through links.
     */
    public function preview(ShareSelection $selection, ShareBudget $budget): ShareRecordCard;

    /**
     * The records the read names, within the budget.
     */
    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage;

    /**
     * The records linked to the shared ones that the read asks for, within the budget.
     */
    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage;

    /**
     * What a shared record shows to someone outside, within the budget.
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent;
}

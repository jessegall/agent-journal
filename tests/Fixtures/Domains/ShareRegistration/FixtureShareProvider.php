<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ShareRegistration;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Support\Data\RecordIdentity;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use App\Support\ShareRecordCard;
use App\Support\ShareRecordEligibility;
use App\Support\ShareRelationRequest;
use App\Support\ShareSelection;
use App\Support\ShareTargetRequest;

/**
 * Discloses records but not their notes, and answers every record as one fixed published card with no linked
 * or owned records.
 */
final class FixtureShareProvider implements ShareRecordProvider
{
    public function canDisclose(RecordIdentity $record): bool
    {
        return $record->type === 'share-registration.record';
    }

    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        return ProjectOwner::global();
    }

    public function preview(ShareSelection $selection, ShareBudget $budget): ShareRecordCard
    {
        return $this->card($selection->root);
    }

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordEligibility
    {
        return new ShareRecordEligibility([], [], null);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordEligibility
    {
        return new ShareRecordEligibility([], [], null);
    }

    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        return new SharedContent($this->card($read->record), 'A record.');
    }

    private function card(RecordIdentity $record): ShareRecordCard
    {
        return new ShareRecordCard($record, 'SharedRecord', '1');
    }
}

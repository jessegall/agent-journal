<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ShareRegistration;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Records\Contracts\ShareBudget;
use App\Deprecated\Records\Contracts\ShareRecordProvider;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareContentRequest;
use App\Deprecated\Support\SharedContent;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Support\ShareRecordPage;
use App\Deprecated\Support\ShareRelationRequest;
use App\Deprecated\Support\ShareSelection;
use App\Deprecated\Support\ShareTargetRequest;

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

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], []);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], []);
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

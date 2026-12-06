<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Binders;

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
 * Reads every batch of binder pages at the versions BinderPublications names; the record with the
 * ineligible id is never disclosable.
 */
final class BinderShareProvider implements ShareRecordProvider
{
    public const string INELIGIBLE_ID = '01jd8x0g9m3qz6v4k200000999';

    public const string HIDDEN_ROOT_ID = '01jd8x0g9m3qz6v4k200000998';

    public function __construct(private readonly BinderPublications $publications) {}

    public function canDisclose(RecordIdentity $record): bool
    {
        return ! in_array($record->id, [self::INELIGIBLE_ID, self::HIDDEN_ROOT_ID], true);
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
        $eligible = array_values(
            array_filter($read->targets, fn (RecordIdentity $target) => $this->canDisclose($target)),
        );
        $ineligible = array_values(
            array_filter($read->targets, fn (RecordIdentity $target) => ! $this->canDisclose($target)),
        );

        return new ShareRecordEligibility(array_map($this->card(...), $eligible), $ineligible, null);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordEligibility
    {
        return new ShareRecordEligibility([], [], null);
    }

    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        return new SharedContent($this->card($read->record), 'A binder page.');
    }

    private function card(RecordIdentity $record): ShareRecordCard
    {
        return new ShareRecordCard($record, "Page {$record->id}", $this->publications->versionOf($record->id));
    }
}

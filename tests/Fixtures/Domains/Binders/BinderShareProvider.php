<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Binders;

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
 * Reads every batch of binder pages at the versions BinderPublication names; the record with the
 * ineligible id is never disclosable.
 */
final class BinderShareProvider implements ShareRecordProvider
{
    public const string INELIGIBLE_ID = '01jd8x0g9m3qz6v4k200000999';

    public const string HIDDEN_ROOT_ID = '01jd8x0g9m3qz6v4k200000998';

    public function __construct(private readonly BinderPublication $publications) {}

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

    public function readTargets(ShareTargetRequest $read, ShareBudget $budget): ShareRecordPage
    {
        $eligible = array_values(
            array_filter($read->targets, fn (RecordIdentity $target) => $this->canDisclose($target)),
        );
        $ineligible = array_values(
            array_filter($read->targets, fn (RecordIdentity $target) => ! $this->canDisclose($target)),
        );

        return new ShareRecordPage(array_map($this->card(...), $eligible), $ineligible);
    }

    public function readRelated(ShareRelationRequest $read, ShareBudget $budget): ShareRecordPage
    {
        return new ShareRecordPage([], []);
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

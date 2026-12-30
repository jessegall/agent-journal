<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Contracts\WaitingRecordSource;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingSelection;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Events\AutomationDraftsEvent;
use Domain\Automation\Models\AutomationDraft;
use Override;

/**
 * The automation drafts that go no further without their user. Whether one does is worked out from what is filled in and
 * from its integrations, so only the drafts changed last are looked at.
 */
#[ForRecord(AutomationDraft::class)]
#[ReloadSignal(AutomationDraftEvent::class, AutomationDraftsEvent::class)]
#[ReadsWholeTable('drafts of automations waiting for a user are few and soon gone', ['automation_drafts'])]
final readonly class WaitingDraftSource implements WaitingRecordSource
{
    /**
     * The most drafts looked at for a viewer.
     */
    private const int READ_LIMIT = 50;

    public function __construct(private DraftGapFinder $gaps, private AutomationNamer $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingFor(WaitingSelection $selection): array
    {
        $drafts = AutomationDraft::query()->forActorIds($selection->viewer->actorIds);

        $selection->askerActorIds->forAll($drafts->forActorIds(...));

        return $drafts
            ->lastChangedFirst()
            ->limit(self::READ_LIMIT)
            ->get()
            ->filter($this->gaps->waitsForUser(...))
            ->sortBy('updated_at')
            ->take($selection->most)
            ->map($this->entryOf(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingAmong(array $recordIds): array
    {
        return AutomationDraft::query()
            ->findMany($recordIds)
            ->filter($this->gaps->waitsForUser(...))
            ->map(static fn (AutomationDraft $draft): string => $draft->id)
            ->values()
            ->all();
    }

    /**
     * What is shown of the draft.
     */
    private function entryOf(AutomationDraft $draft): WaitingRecord
    {
        $name = Option::fromValue($this->names->nameOf($draft->definition()));

        return new WaitingRecord(
            RecordReference::of($draft),
            $name->getOrElse(__('automation.draft.new')),
            Icon::Effort,
            route('automation_drafts.show', $draft->id),
            $draft->updated_at,
            new Some($draft->homeReference()),
            new Some($draft->actor_id),
        );
    }
}

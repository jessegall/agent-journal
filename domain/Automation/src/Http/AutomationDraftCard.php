<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Automation\Data\AutomationDraftCardData;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Override;

/**
 * The card of a draft an agent made, with the buttons that sign in, do without an integration, run it and turn it on.
 */
#[ReloadSignal(AutomationDraftEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(AutomationDraft::class, AutomationDraftCardData::class, showsOnlyWhereMarked: true)]
final readonly class AutomationDraftCard extends RecordCard
{
    public function __construct(private AutomationDraftReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $drafts = AutomationDraft::query()->findMany($recordIds);
        $found = $this->reader->findEach($drafts);
        $cards = [];

        foreach ($drafts as $draft) {
            $cards[$draft->id] = Option::fromArraysValue($found, $draft->id)
                ->map(AutomationDraftCardData::of(...))
                ->getOrCall(static fn (): AutomationDraftCardData => AutomationDraftCardData::hidden($draft));
        }

        return $cards;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownRecords(array $records): array
    {
        $drafts = AutomationDraft::query()->findMany(array_column($records, 'id'));

        return $drafts->map(static fn (AutomationDraft $draft) => $draft->homeReference())->values()->all();
    }
}

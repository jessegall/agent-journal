<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Automation\Data\AutomationDraftCardData;
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftGapFinder;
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
    public function __construct(private AutomationDraftReader $reader, private DraftGapFinder $gaps) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return AutomationDraft::findById($recordId)->filter($this->gaps->waitsForUser(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (AutomationDraft::query()->findMany($recordIds) as $draft) {
            $cards[$draft->id] = $this->reader->findData($draft)
                ->map(static fn (AutomationDraftData $data): AutomationDraftCardData => AutomationDraftCardData::of($data))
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

        return array_values($drafts->map(static fn (AutomationDraft $draft) => $draft->homeReference())->all());
    }
}

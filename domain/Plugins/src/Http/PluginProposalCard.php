<?php

declare(strict_types=1);

namespace Domain\Plugins\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Plugins\Data\PluginProposalCardData;
use Domain\Plugins\Events\PluginProposalEvent;
use Domain\Plugins\Http\Support\PluginProposalReader;
use Domain\Plugins\Models\PluginProposal;
use Override;

/**
 * The card of a plugin an agent proposed, on which an owner of the journal approves or refuses it.
 */
#[ReloadSignal(PluginProposalEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(PluginProposal::class, PluginProposalCardData::class, showsOnlyWhereMarked: true)]
final readonly class PluginProposalCard extends RecordCard
{
    public function __construct(private PluginProposalReader $proposals) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return PluginProposal::query()->whereKey($recordId)->waiting()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        return $this->proposals->cardsOf($recordIds);
    }
}

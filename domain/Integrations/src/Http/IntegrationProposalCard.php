<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Integrations\Data\IntegrationProposalCardData;
use Domain\Integrations\Events\IntegrationProposalEvent;
use Domain\Integrations\Models\IntegrationProposal;
use Override;

/**
 * The card of an integration an agent proposes, with the buttons that review and deny it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(IntegrationProposalEvent::class)]
#[CardOf(IntegrationProposal::class, IntegrationProposalCardData::class, showsOnlyWhereMarked: true)]
final readonly class IntegrationProposalCard extends RecordCard
{
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return IntegrationProposal::query()->whereKey($recordId)->waiting()->exists();
    }
}

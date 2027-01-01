<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Toolkits\Data\ImageProposalCardData;
use Domain\Toolkits\Events\ToolkitImageProposalEvent;
use Domain\Toolkits\Http\Support\ImageProposalReader;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Override;

/**
 * The card of a tool an agent proposed for an image, on which a user approves or declines it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(ToolkitImageProposalEvent::class)]
#[CardOf(ToolkitImageProposal::class, ImageProposalCardData::class, showsOnlyWhereMarked: true)]
final readonly class ImageProposalCard extends RecordCard
{
    public function __construct(private ImageProposalReader $proposals) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (ToolkitImageProposal::query()->with('image')->findMany($recordIds) as $proposal) {
            $cards[$proposal->id] = ImageProposalCardData::ofProposal($proposal, $this->proposals->dataOf($proposal));
        }

        return $cards;
    }
}

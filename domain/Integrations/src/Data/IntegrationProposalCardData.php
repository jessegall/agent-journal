<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Models\IntegrationProposal;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a proposed integration: its name, the address its requests go to, why it is proposed and the buttons that
 * decide it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class IntegrationProposalCardData extends RecordCardData
{
    /**
     * The component that draws the proposal under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/ProposalCardBody';

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly IntegrationProposalDecisionData $decision,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Connections, $badge, $status, $href, $body);
    }

    /**
     * The card of the proposal: that it waits for the viewer, or how it ended, with a mark on the icon of one that waits
     * or was approved.
     */
    public static function fromIntegrationProposal(IntegrationProposal $integrationProposal): self
    {
        $current = $integrationProposal->currentStatus();
        $isWaiting = $integrationProposal->isWaiting();

        $card = new self(
            __('integrations.proposal.label'),
            $integrationProposal->name,
            ReaderStateData::from([
                'label' => $current->label(),
                'tone' => $current->tone(),
            ]),
            $isWaiting ? RecordCardStatus::Waiting : RecordCardStatus::Ended,
            route('integrations.proposals.show', $integrationProposal->id),
            IntegrationProposalDecisionData::from($integrationProposal),
        );

        if ($isWaiting) {
            $value = RecordCardValueData::waitsForViewer();
        } else {
            $value = RecordCardValueData::text($current->label());
        }

        $valued = $card->withValue($value);

        if ($current->isOneOf(IntegrationProposalStatus::Waiting, IntegrationProposalStatus::Approved)) {
            return $valued->withIconStatus($current->iconStatus());
        }

        return $valued;
    }
}

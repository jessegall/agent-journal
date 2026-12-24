<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step in which the address an agent gave is read: the address, and what the journal does there.
 */
#[TypeScript]
final class ProposalReadingFormData extends JournalData
{
    public function __construct(
        public readonly string $address,
        public readonly string $status,
        public readonly string $readHref,
        public readonly string $refuseHref,
    ) {}

    /**
     * The step of the draft that was made of a proposal.
     */
    public static function fromServiceDraft(ServiceDraftData $draft): self
    {
        $proposalId = $draft->proposalId->getOrThrow(ServiceDraftRefused::expired());
        $host = (string) parse_url($draft->destination(), PHP_URL_HOST);

        return new self(
            $draft->destination(),
            __('integrations.proposal_reading.status', ['host' => $host]),
            route('integrations.services.read-proposed', $draft->id),
            ReaderActionAddress::of(RefuseIntegrationProposalCommand::class, $proposalId),
        );
    }
}

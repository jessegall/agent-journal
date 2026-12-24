<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The review of a proposed integration: its name, where it is used, where its requests go and what it can do.
 */
#[TypeScript]
final class ProposalReviewFormData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $address
     * @param  list<IntegrationReachOptionData>  $reaches
     * @param  list<ProposedActionGroupData>  $groups
     * @param  string  $approveHref
     * @param  string  $refuseHref
     */
    public function __construct(
        public readonly string $name,
        public readonly string $address,
        #[DataCollectionOf(IntegrationReachOptionData::class)]
        public readonly array $reaches,
        #[DataCollectionOf(ProposedActionGroupData::class)]
        public readonly array $groups,
        public readonly string $approveHref,
        public readonly string $refuseHref,
    ) {}

    /**
     * The review of the draft that was made of a proposal.
     */
    public static function fromServiceDraft(ServiceDraftData $draft): self
    {
        $proposalId = $draft->proposalId->getOrThrow(ServiceDraftRefused::expired());

        return new self(
            $draft->reading->name,
            $draft->destination(),
            IntegrationReachOptionData::choices(),
            ProposedActionGroupData::ofDraft($draft),
            route('integrations.services.approve', $draft->id),
            ReaderActionAddress::of(RefuseIntegrationProposalCommand::class, $proposalId),
        );
    }
}

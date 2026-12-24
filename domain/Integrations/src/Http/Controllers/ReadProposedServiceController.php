<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Requests\ReadProposedServiceRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\ProposedAddressReader;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Reads the address an agent gave for the review of its user, without saving anything.
 */
final readonly class ReadProposedServiceController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private ProposedAddressReader $services,
        private PageActionResponder $responses,
        private CurrentActor $current,
    ) {}

    /**
     * Keeps what was read and goes on to signing in, or straight to the review.
     */
    public function __invoke(ReadProposedServiceRequest $request): RedirectResponse
    {
        $kept = $this->drafts->get($request->draftId());

        $proposal = $this->proposalOf($kept);

        $proposal->assertDecidableBy($this->current->actor());

        $read = $kept->withReading($this->services->read($kept->reading));

        $this->drafts->keep($read);

        return $this->responses->backWithDialog(ServiceStep::firstOf($read));
    }

    /**
     * What the agent proposed; nothing is sent to its address once that ended.
     */
    private function proposalOf(ServiceDraftData $draft): IntegrationProposal
    {
        $proposalId = $draft->proposalId->getOrThrow(ServiceDraftRefused::expired());

        return IntegrationProposal::query()->findOrFail($proposalId);
    }
}

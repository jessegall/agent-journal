<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Requests\IntegrationProposalRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Opens the review of what an agent proposed, without saving anything.
 */
#[Policy(IntegrationProposal::class, Authorize::Update)]
final readonly class ReviewProposalController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private PageActionResponder $responses,
        private CurrentActor $current,
    ) {}

    /**
     * Keeps the proposal as a draft of the user and goes on to signing in, or straight to the review.
     */
    public function __invoke(IntegrationProposalRequest $request): RedirectResponse
    {
        $proposal = $request->record();

        $proposal->assertDecidableBy($this->current->actor());

        $draft = ServiceDraftData::ofProposal($proposal);

        $this->drafts->keep($draft);

        return $this->responses->backWithDialog(ServiceStep::firstOf($draft));
    }
}

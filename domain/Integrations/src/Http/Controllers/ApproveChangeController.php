<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Requests\ApproveChangeRequest;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Approves a reviewed change: the integration becomes what its agent proposed.
 */
final readonly class ApproveChangeController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private CommandBus $commands,
        private PageActionResponder $responses,
    ) {}

    /**
     * Saves exactly what the draft holds, and goes back to the chat; refused when the integration changed since.
     */
    public function __invoke(ApproveChangeRequest $request): RedirectResponse
    {
        $kept = $this->drafts->get($request->draftId());
        $proposalId = $kept->proposalId->getOrThrow(ServiceDraftRefused::expired());
        $data = $kept->toService($kept->reading->name, ActionChoiceData::from(['isAll' => true]));

        $this->commands->dispatch(new AcceptIntegrationProposalCommand($proposalId, $data));

        $this->drafts->forget($kept->id);

        return $this->responses->back();
    }
}

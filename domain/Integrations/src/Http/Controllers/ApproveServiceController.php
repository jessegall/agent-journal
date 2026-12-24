<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Requests\ApproveServiceRequest;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Approves a reviewed proposal: its service becomes an integration of the user, in one chat or in all of them.
 */
final readonly class ApproveServiceController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private CommandBus $commands,
        private PageActionResponder $responses,
    ) {}

    /**
     * Saves exactly what the draft holds, whatever else the form sends, and goes back to the chat.
     */
    public function __invoke(ApproveServiceRequest $request, string $draft): RedirectResponse
    {
        $kept = $this->drafts->get($draft);
        $proposalId = $kept->proposalId->getOrThrow(ServiceDraftRefused::expired());
        $proposal = IntegrationProposal::query()->findOrFail($proposalId);
        $inboxId = $request->reach()->inboxOf($proposal->inbox_id);
        $data = $kept->toService($request->name(), $request->chosen(), $inboxId);

        $this->commands->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $data));

        $this->drafts->forget($draft);

        return $this->responses->back();
    }
}

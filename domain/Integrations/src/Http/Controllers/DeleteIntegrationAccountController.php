<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\IntegrationsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Disconnect action of an integration account's reader.
 */
final readonly class DeleteIntegrationAccountController
{
    public function __construct(
        private IntegrationsStore $integrations,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Disconnects the account and goes to the integrations list, saying it is gone.
     */
    public function __invoke(IntegrationRequest $request): RedirectResponse
    {
        $account = $request->record()->asResource();
        $this->integrations->delete($this->current->actor(), $account->id);
        $list = route('integrations.index');

        return $this->responder->toWithNotice($list, $account->disconnectedNotice());
    }
}

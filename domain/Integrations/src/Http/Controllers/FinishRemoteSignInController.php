<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Http\Requests\IntegrationRemoteSignInReturnRequest;
use Domain\Integrations\Http\Support\ServiceStep;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Domain\Integrations\Support\SignInRenewer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Where the browser comes back from the sign-in page of a remote MCP server.
 */
final readonly class FinishRemoteSignInController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private RemoteSignIn $signIn,
        private ServiceReader $services,
        private SignInRenewer $renewer,
        private PageActionResponder $responses,
        private Redirector $redirect,
    ) {}

    /**
     * Reads the tools with the sign-in and shows the review; says why when the sign-in did not work.
     */
    public function __invoke(IntegrationRemoteSignInReturnRequest $request): RedirectResponse
    {
        $id = (string) $request->session()->pull(StartRemoteSignInController::DRAFT);
        $list = route('integrations.index');

        try {
            $draft = $this->signedIn($this->drafts->get($id));

            if ($draft->isSignInOnly) {
                return $this->signedInAgain($draft);
            }

            $this->drafts->keep($draft);
        } catch (DomainRefusal $refused) {
            return $this->responses->redirectWithNotice($list, $refused->getMessage());
        }

        return $this->responses->redirectWithDialog($list, ServiceStep::reviewOf($draft));
    }

    /**
     * Gives the account the sign-in, and opens its page.
     */
    private function signedInAgain(ServiceDraftData $draft): RedirectResponse
    {
        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        $this->renewer->keep($account, $draft->signIn->getOrThrow(ServiceDraftRefused::signInMissing()));

        $this->drafts->forget($draft->id);

        return $this->redirect->route('integrations.show', $account->id);
    }

    /**
     * The service with the sign-in the server gave, and its actions read with it.
     */
    private function signedIn(ServiceDraftData $draft): ServiceDraftData
    {
        $signedIn = $this->signIn->finish($draft->destination());

        return $this->services->withTools($draft, $signedIn)->withSignIn(RemoteSignIn::TOKEN, $signedIn);
    }
}

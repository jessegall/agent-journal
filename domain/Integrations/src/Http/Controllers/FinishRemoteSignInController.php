<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ServiceReviewDialog;
use Domain\Integrations\Http\Requests\IntegrationRemoteSignInReturnRequest;
use Domain\Integrations\RemoteMcp\RemoteSignIn;
use Domain\Integrations\Support\ServiceDraftCache;
use Domain\Integrations\Support\ServiceReader;
use Illuminate\Http\RedirectResponse;

/**
 * Where the browser comes back from the sign-in page of a remote MCP server.
 */
final readonly class FinishRemoteSignInController
{
    public function __construct(
        private ServiceDraftCache $drafts,
        private RemoteSignIn $signIn,
        private ServiceReader $services,
        private PageActionResponder $responses,
    ) {}

    /**
     * Reads the tools with the sign-in and shows the review; says why when the sign-in did not work.
     */
    public function __invoke(IntegrationRemoteSignInReturnRequest $request): RedirectResponse
    {
        $id = (string) $request->session()->pull(StartRemoteSignInController::DRAFT);
        $list = route('integrations.index');

        try {
            $this->drafts->keep($this->signedIn($this->drafts->get($id)));
        } catch (DomainRefusal $refused) {
            return $this->responses->redirectWithNotice($list, $refused->getMessage());
        }

        $review = DialogReferenceData::forRecord(ServiceReviewDialog::class, $id);

        return $this->responses->redirectWithDialog($list, $review);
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

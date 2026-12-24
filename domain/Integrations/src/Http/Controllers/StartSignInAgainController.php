<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceDraftCache;
use Illuminate\Http\RedirectResponse;

/**
 * Opens the form that signs an integration in again after its service refused the saved key.
 */
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class StartSignInAgainController
{
    public function __construct(private ServiceDraftCache $drafts, private PageActionResponder $responses) {}

    /**
     * Keeps the integration as it is as a draft that only takes a sign-in.
     */
    public function __invoke(IntegrationRequest $request): RedirectResponse
    {
        $draft = ServiceDraftData::ofSignIn($request->account()->getDescribedService());

        $this->drafts->keep($draft);

        return $this->responses->backWithDialog(DialogReferenceData::forRecord(ServiceSignInDialog::class, $draft->id));
    }
}

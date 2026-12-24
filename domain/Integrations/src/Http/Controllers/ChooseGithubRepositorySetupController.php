<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Http\Requests\SetupConnectGithubAccountRepositoryChooseRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the connected GitHub account of the repository chosen for a new project, and goes on to the choice of its branch.
 */
#[Policy(IntegrationAccount::class, Authorize::Use)]
final readonly class ChooseGithubRepositorySetupController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * Keeps the account for the next steps and opens the preview of the repository.
     */
    public function __invoke(
        SetupConnectGithubAccountRepositoryChooseRequest $request,
        IntegrationAccount $integration,
    ): RedirectResponse {

        $integration->assertConnected();

        SetupGithubData::from(['accountId' => $integration->id])->keepIn($request->session());

        $dialog = DialogReferenceData::to(GithubRepositoryPreviewDialog::class);

        return $this->responder->backWithDialog($dialog, ['repository' => $request->repository()]);
    }
}

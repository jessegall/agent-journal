<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Dialogs\GithubRepositoryPreviewDialog;
use Domain\Integrations\Http\Requests\SetupConnectGithubAccountRepositoryChooseRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the connected GitHub account of the repository chosen for a new project, and goes on to the choice of its branch.
 */
final readonly class ChooseGithubRepositorySetupController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * Keeps the account for the next steps and opens the preview of the repository.
     */
    public function __invoke(SetupConnectGithubAccountRepositoryChooseRequest $request): RedirectResponse
    {
        $account = $request->account();

        $account->assertConnected();

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        $dialog = DialogReferenceData::to(GithubRepositoryPreviewDialog::class);

        return $this->responder->backWithDialog($dialog, ['repository' => $request->repository()]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Http\Data\DialogReferenceData;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Dialogs\GithubRepositoriesDialog;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the connected GitHub account chosen for adding a project, and goes on to its repositories.
 */
final readonly class ChooseGithubAccountSetupController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * Keeps the chosen account for the next steps and opens its repositories.
     */
    public function __invoke(IntegrationRequest $request): RedirectResponse
    {
        $account = $request->record();

        $account->assertConnected();

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        return $this->responder->backWithDialog(DialogReferenceData::to(GithubRepositoriesDialog::class));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use Domain\Integrations\Data\SetupGithubData;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Keeps the connected GitHub account chosen for adding a project, and goes on to its repositories.
 */
final readonly class ChooseGithubAccountSetupController
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Keeps the chosen account for the next steps and opens its repositories.
     */
    public function __invoke(IntegrationRequest $request): RedirectResponse
    {
        $account = $request->record();

        $account->assertConnected();

        SetupGithubData::from(['accountId' => $account->id])->keepIn($request->session());

        return $this->redirect->route('projects.add.github.repositories');
    }
}

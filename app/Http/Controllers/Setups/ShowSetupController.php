<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\ReadyPage;
use App\Http\Pages\Setups\WelcomePage;
use App\Http\Requests\Setups\SetupRequest;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;

/**
 * Shows the step the owner's setup run is at, drawn by that step's own page.
 */
final readonly class ShowSetupController
{
    public const string WELCOME_PAGE = WelcomePage::COMPONENT;

    public const string READY_PAGE = ReadyPage::COMPONENT;

    public function __invoke(SetupRequest $request, SetupCatalogue $setups): PageObject
    {
        $run = SetupRun::findOfOwner($request->runId());
        $page = $setups->find($run->setup_key)->step($run->step_key)->page;

        return $page::from();
    }
}

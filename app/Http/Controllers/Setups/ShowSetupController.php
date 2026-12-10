<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Http\Controllers\JournalController;
use App\Http\Resolvers\Setups\SetupStepPageResolver;
use Inertia\Response;

/**
 * Shows the step the owner's setup run is at, drawn by that step's own page.
 *
 * @deprecated
 */
final readonly class ShowSetupController extends JournalController
{
    public function __invoke(SetupStepPageResolver $stepPage): Response
    {
        return $this->renderPage($stepPage->resolve());
    }
}

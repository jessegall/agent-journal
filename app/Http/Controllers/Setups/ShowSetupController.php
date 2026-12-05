<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Http\Pages\PageObject;
use App\Http\Resolvers\Setups\SetupStepPageResolver;

/**
 * Shows the step the owner's setup run is at, drawn by that step's own page.
 */
final readonly class ShowSetupController
{
    public function __invoke(SetupStepPageResolver $stepPage): PageObject
    {
        $page = $stepPage->resolve();

        return $page::from();
    }
}

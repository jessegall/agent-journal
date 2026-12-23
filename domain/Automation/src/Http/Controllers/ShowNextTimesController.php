<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use Domain\Automation\Data\NextTimesData;
use Domain\Automation\Http\Requests\NextTimesRequest;

/**
 * Shows when an automation would run, before it is saved.
 */
final readonly class ShowNextTimesController
{
    /**
     * The next times of the form, read from the clock the automation runs on.
     */
    public function __invoke(NextTimesRequest $request): NextTimesData
    {
        return NextTimesData::ofTrigger($request->trigger());
    }
}

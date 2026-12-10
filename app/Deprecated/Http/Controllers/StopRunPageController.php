<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use Illuminate\Http\RedirectResponse;

/**
 * A viewer stops the run shown; a refusal is shown on the page.
 *
 * @deprecated
 */
final readonly class StopRunPageController
{
    #[DispatchesCommand(StopProcessRunCommand::class)]
    public function __invoke(RunPageRequest $request, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new StopProcessRunCommand($request->runId(), 'stopped from the run page'));
    }
}

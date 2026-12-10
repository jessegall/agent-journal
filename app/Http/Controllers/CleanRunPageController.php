<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\RunPageRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Processes\Commands\CleanProcessOutput\CleanProcessOutputCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Removes the stored output of the run shown, after the page showed how many bytes go.
 *
 * @deprecated
 */
final readonly class CleanRunPageController
{
    #[DispatchesCommand(CleanProcessOutputCommand::class)]
    public function __invoke(RunPageRequest $request, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new CleanProcessOutputCommand([$request->runId()], false));
    }
}

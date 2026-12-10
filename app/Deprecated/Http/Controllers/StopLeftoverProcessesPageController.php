<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Processes\Commands\StopLeftoverProcesses\StopLeftoverProcessesCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class StopLeftoverProcessesPageController
{
    #[DispatchesCommand(StopLeftoverProcessesCommand::class)]
    public function __invoke(RunPageRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new StopLeftoverProcessesCommand($form->runId()));
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\RunPageRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Processes\Commands\VerifyRestoredOutput\VerifyRestoredOutputCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Checks the run shown against its original chunk checksums after its output was restored to the disk.
 *
 * @deprecated
 */
final readonly class VerifyRestoredOutputPageController
{
    #[DispatchesCommand(VerifyRestoredOutputCommand::class)]
    public function __invoke(RunPageRequest $request, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new VerifyRestoredOutputCommand($request->runId()));
    }
}

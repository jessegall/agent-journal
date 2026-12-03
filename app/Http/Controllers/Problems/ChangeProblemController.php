<?php

declare(strict_types=1);

namespace App\Http\Controllers\Problems;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Problems\ChangeProblemRequest;
use App\Http\Responses\PageActionResponses;
use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner fixes, auto-fixes, hides or shows again a problem, or fixes or shows all.
 */
final readonly class ChangeProblemController
{
    #[Dispatches(ChangeProblemCommand::class)]
    public function __invoke(
        ChangeProblemRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run($request->toData()->command());

        return $responses->back();
    }
}

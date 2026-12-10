<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Domain\Problems\Http\Requests\ChangeProblemRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The owner fixes, auto-fixes, hides or shows again a problem, or fixes or shows all.
 *
 * @deprecated
 */
final readonly class ChangeProblemController
{
    #[DispatchesCommand(ChangeProblemCommand::class)]
    public function __invoke(
        ChangeProblemRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->toData()->command());

        return $responses->back();
    }
}

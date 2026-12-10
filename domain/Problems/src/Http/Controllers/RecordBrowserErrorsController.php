<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Domain\Problems\Http\Requests\RecordBrowserErrorsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's browser reports the errors the app's own scripts raised, so they show among the problems.
 *
 * @deprecated
 */
final readonly class RecordBrowserErrorsController
{
    #[DispatchesCommand(RecordBrowserErrorsCommand::class)]
    public function __invoke(
        RecordBrowserErrorsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->toData()->command());

        return $responses->back();
    }
}

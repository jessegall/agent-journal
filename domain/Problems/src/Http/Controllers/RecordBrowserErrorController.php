<?php

declare(strict_types=1);

namespace Domain\Problems\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Problems\Commands\RecordBrowserError\RecordBrowserErrorCommand;
use Domain\Problems\Http\Requests\RecordBrowserErrorRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's browser reports an error the app's own scripts raised, so it shows among the problems.
 */
final readonly class RecordBrowserErrorController
{
    #[Dispatches(RecordBrowserErrorCommand::class)]
    public function __invoke(
        RecordBrowserErrorRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run($request->toData()->command());

        return $responses->back();
    }
}

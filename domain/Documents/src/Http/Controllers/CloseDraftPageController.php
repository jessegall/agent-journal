<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Http\Requests\DraftPageRequest;
use Illuminate\Http\RedirectResponse;

final readonly class CloseDraftPageController
{
    #[Dispatches(CloseDocumentCommand::class)]
    public function __invoke(DraftPageRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new CloseDocumentCommand($request->target()));

        return $responses->back();
    }
}

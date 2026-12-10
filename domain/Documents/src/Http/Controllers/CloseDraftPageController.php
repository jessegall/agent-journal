<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Http\Requests\DraftPageRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CloseDraftPageController
{
    #[DispatchesCommand(CloseDocumentCommand::class)]
    public function __invoke(DraftPageRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new CloseDocumentCommand($request->target()));

        return $responses->back();
    }
}

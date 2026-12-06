<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Documents\Commands\RecoverDocument\RecoverDocumentCommand;
use Domain\Documents\Http\Requests\DraftPageRequest;
use Illuminate\Http\RedirectResponse;

final readonly class RecoverDocumentPageController
{
    #[DispatchesCommand(RecoverDocumentCommand::class)]
    public function __invoke(DraftPageRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new RecoverDocumentCommand($request->target(), $request->toData()->reason));

        return $responses->back();
    }
}

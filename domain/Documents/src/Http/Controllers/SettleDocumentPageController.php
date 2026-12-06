<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Documents\Commands\SettleDocument\SettleDocumentCommand;
use Domain\Documents\Http\Requests\SettleRecordRequest;
use Illuminate\Http\RedirectResponse;

final readonly class SettleDocumentPageController
{
    #[DispatchesCommand(SettleDocumentCommand::class)]
    public function __invoke(SettleRecordRequest $request, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new SettleDocumentCommand($request->documentNumber(), $request->revision(), $request->reason()));

        return $responses->back();
    }
}

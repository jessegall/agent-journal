<?php

declare(strict_types=1);

namespace App\Http\Controllers\Links;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Links\LinkRecordsRequest;
use App\Http\Responses\PageActionResponses;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Contracts\RecordRepository;
use Illuminate\Http\RedirectResponse;

final readonly class LinkRecordsController
{
    #[Dispatches(LinkRecordsCommand::class)]
    public function __invoke(
        LinkRecordsRequest $request,
        CommandBus $commands,
        RecordRepository $records,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new LinkRecordsCommand($request->source($records), $request->target($records)));

        return $responses->back();
    }
}

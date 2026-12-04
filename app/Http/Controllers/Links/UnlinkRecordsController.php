<?php

declare(strict_types=1);

namespace App\Http\Controllers\Links;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Links\LinkRecordsRequest;
use App\Http\Responses\PageActionResponses;
use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Records\Contracts\RecordRepository;
use Illuminate\Http\RedirectResponse;

final readonly class UnlinkRecordsController
{
    #[Dispatches(UnlinkRecordsCommand::class)]
    public function __invoke(
        LinkRecordsRequest $request,
        CommandBus $commands,
        RecordRepository $records,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new UnlinkRecordsCommand($request->source($records), $request->target($records)));

        return $responses->back();
    }
}

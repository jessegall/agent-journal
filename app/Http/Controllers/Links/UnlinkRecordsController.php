<?php

declare(strict_types=1);

namespace App\Http\Controllers\Links;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Links\LinkRecordsRequest;
use App\Http\Resolvers\Links\LinkSourceResolver;
use App\Http\Resolvers\Links\LinkTargetResolver;
use App\Http\Responses\PageActionResponder;
use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class UnlinkRecordsController
{
    #[DispatchesCommand(UnlinkRecordsCommand::class)]
    public function __invoke(
        LinkRecordsRequest $request,
        CommandBus $commands,
        LinkSourceResolver $source,
        LinkTargetResolver $target,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new UnlinkRecordsCommand(new RecordPair($source->resolve(), $target->resolve())));

        return $responses->back();
    }
}

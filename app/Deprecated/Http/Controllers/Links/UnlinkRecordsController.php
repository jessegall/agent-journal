<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Links;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Links\LinkRecordsRequest;
use App\Deprecated\Http\Resolvers\Links\LinkSourceResolver;
use App\Deprecated\Http\Resolvers\Links\LinkTargetResolver;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Deprecated\Records\Dtos\RecordPair;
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

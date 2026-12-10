<?php

declare(strict_types=1);

namespace App\Http\Controllers\Links;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Links\LinkRecordsRequest;
use App\Http\Resolvers\Links\LinkSourceResolver;
use App\Http\Resolvers\Links\LinkTargetResolver;
use App\Http\Responses\PageActionResponder;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class LinkRecordsController
{
    #[DispatchesCommand(LinkRecordsCommand::class)]
    public function __invoke(
        LinkRecordsRequest $request,
        CommandBus $commands,
        LinkSourceResolver $source,
        LinkTargetResolver $target,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new LinkRecordsCommand(new RecordPair($source->resolve(), $target->resolve())));

        return $responses->back();
    }
}

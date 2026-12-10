<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing\Api;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Records\Contracts\RecordRegistry;
use App\Sharing\Commands\RequestShare\RequestShareCommand;
use App\Sharing\Data\ShareProposalStatusData;
use App\Sharing\Dtos\RequestSharePayload;
use App\Support\RecordReference;

/**
 * Proposes sharing the named record and answers the proposal.
 *
 * @deprecated
 */
final readonly class RequestShareController
{
    #[DispatchesCommand(RequestShareCommand::class)]
    public function __invoke(
        RequestSharePayload $call,
        RecordRegistry $records,
        CommandBus $commands,
    ): ShareProposalStatusData {
        $reference = RecordReference::ofWrittenNumber($call->alias, $call->number);
        $root = $records->identify($reference);
        $status = $commands->run(new RequestShareCommand($root, $call->requestKey->value))->get();

        return ShareProposalStatusData::from($status);
    }
}

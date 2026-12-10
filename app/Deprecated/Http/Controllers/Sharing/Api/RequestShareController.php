<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing\Api;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Sharing\Commands\RequestShare\RequestShareCommand;
use App\Deprecated\Sharing\Data\ShareProposalStatusData;
use App\Deprecated\Sharing\Dtos\RequestSharePayload;
use App\Deprecated\Support\RecordReference;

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

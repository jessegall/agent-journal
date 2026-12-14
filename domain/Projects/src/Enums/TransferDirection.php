<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Models\ProjectTransfer;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Which way a transfer moves files: from the linked machine to the journal, or from the journal to the machine.
 */
enum TransferDirection: string
{
    use ComparesSelf;

    case Get = 'get';
    case Send = 'send';

    /**
     * The job that moves the chosen files of the transfer: sending writes them into a copy of the project's files,
     * getting packs them for the machine to download.
     *
     * @param  string  $projectId
     * @param  ProjectTransfer  $transfer
     * @return Option<BusMessage>
     */
    public function jobFor(string $projectId, ProjectTransfer $transfer): Option
    {
        return match ($this) {
            self::Send => $transfer->operation_id->map(static fn (string $operationId): BusMessage => new SendProjectTransfer($projectId, $operationId)),
            self::Get => new Some(new PackProjectTransfer($projectId, $transfer->id)),
        };
    }
}

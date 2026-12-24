<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\TransferRecord;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Resources\RecordTransferResource;

/**
 * Hands a record of the actor, or of an agent below it, to another agent or a user.
 *
 * @extends RecordShareCommand<RecordTransferResource>
 */
final readonly class TransferRecordCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $record  the record, written type:id
     * @param  string  $receiver  who gets it, such as agent:17 or the id of an agent or a user
     */
    public function __construct(public string $record, public string $receiver) {}
}

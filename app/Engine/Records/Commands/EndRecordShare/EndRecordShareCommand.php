<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\EndRecordShare;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Dto\Audience;

/**
 * Ends that others find a record of the actor.
 *
 * @extends RecordShareCommand<null>
 */
final readonly class EndRecordShareCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $record  the record, written type:id
     * @param  Audience  $audience
     */
    public function __construct(public string $record, public Audience $audience) {}
}

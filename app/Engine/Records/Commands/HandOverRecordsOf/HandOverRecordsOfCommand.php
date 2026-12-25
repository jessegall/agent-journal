<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\HandOverRecordsOf;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;

/**
 * Hands every record of one type an actor has to another agent or a user, such as the documents of a deleted agent.
 *
 * @extends RecordShareCommand<mixed>
 */
#[PageCommand]
final readonly class HandOverRecordsOfCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $type  the type of the records, such as document
     * @param  string  $owner  the id of the actor that has them
     * @param  string  $receiver  the id of who gets them
     */
    public function __construct(public string $type, public string $owner, public string $receiver) {}
}

<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\HandOverRecord;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;

/**
 * Hands a record to another agent or a user from a page, and has who gave it still find it when the user keeps that.
 *
 * @extends RecordShareCommand<mixed>
 */
#[PageCommand]
final readonly class HandOverRecordCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $record  the record, written type:id
     * @param  string  $receiver  the id of who gets it
     * @param  bool  $staysShared  whether the one who had it still finds it
     */
    public function __construct(public string $record, public string $receiver, public bool $staysShared = false) {}
}

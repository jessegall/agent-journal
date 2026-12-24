<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\ShareRecord;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Resources\RecordShareResource;

/**
 * Has others find a record of the actor in their lists and their search.
 *
 * @extends RecordShareCommand<RecordShareResource>
 */
final readonly class ShareRecordCommand extends RecordShareCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $record  the record, written type:id
     * @param  Audience  $audience
     */
    public function __construct(public string $record, public Audience $audience) {}
}

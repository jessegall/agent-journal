<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\ShareRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;

#[Handles(ShareRecordCommand::class)]
final readonly class ShareRecordHandler extends CommandHandler
{
    public function __construct(private RecordOwnerFilter $owners) {}

    /**
     * Shares the record, which the actor or one of the agents below it has.
     */
    public function handle(ShareRecordCommand $command, Actor $actor): RecordShare
    {
        $record = RecordReference::fromText($command->record);

        $this->owners->assertOwned($record, $actor);

        return RecordShare::between($actor, $record, $command->audience);
    }
}

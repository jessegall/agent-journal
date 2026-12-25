<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\EndRecordShare;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;

#[Handles(EndRecordShareCommand::class)]
final readonly class EndRecordShareHandler extends CommandHandler
{
    public function __construct(private RecordOwnerFilter $owners) {}

    /**
     * Ends the share; nothing happens to a record that is not shared with them.
     */
    public function handle(EndRecordShareCommand $command, Actor $actor): void
    {
        $record = RecordReference::fromText($command->record);

        $this->owners->assertOwned($record, $actor);

        foreach (RecordShare::query()->ofRecord($record)->havingAudience($command->audience)->get() as $share) {
            $share->delete();
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\ShareRecordWithOnly;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;

#[Handles(ShareRecordWithOnlyCommand::class)]
final readonly class ShareRecordWithOnlyHandler extends CommandHandler
{
    public function __construct(private RecordOwnerFilter $owners) {}

    /**
     * Ends the shares that are left out together, and shares the record with who is new.
     */
    public function handle(ShareRecordWithOnlyCommand $command, Actor $actor): void
    {
        $record = RecordReference::fromText($command->record);

        $this->owners->assertOwned($record, $actor);

        $shared = [];

        foreach (RecordShare::query()->ofRecord($record)->inPartsById() as $share) {
            $shared[$share->audience()->toText()] = $share;
        }

        $chosen = array_flip($command->audiences);

        RecordShare::endTogether(array_values(array_diff_key($shared, $chosen)));

        foreach (array_keys(array_diff_key($chosen, $shared)) as $audience) {
            RecordShare::between($actor, $record, Audience::fromText($audience));
        }
    }
}

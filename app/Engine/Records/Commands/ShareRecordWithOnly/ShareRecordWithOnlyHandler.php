<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\ShareRecordWithOnly;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordReference;
use Generator;

#[Handles(ShareRecordWithOnlyCommand::class)]
final readonly class ShareRecordWithOnlyHandler extends CommandHandler
{
    /**
     * Ends each share that is left out and shares the record with who is new.
     *
     * @param  ShareRecordWithOnlyCommand  $command
     * @return Generator<int, AtomicCommandBatch>
     */
    public function handle(ShareRecordWithOnlyCommand $command): Generator
    {
        yield $this->atomic(self::changesFor($command));
    }

    /**
     * What ends and what is new.
     *
     * @param  ShareRecordWithOnlyCommand  $command
     * @return Generator<int, RecordShareCommand<mixed>>
     */
    private static function changesFor(ShareRecordWithOnlyCommand $command): Generator
    {
        $record = RecordReference::fromText($command->record);
        $shares = RecordShare::query()->ofRecord($record)->inPartsById();
        $shared = $shares->map(static fn (RecordShare $share): string => $share->audience()->toText())->all();

        foreach (array_diff($shared, $command->audiences) as $left) {
            yield new EndRecordShareCommand($command->record, Audience::fromText($left));
        }

        foreach (array_diff($command->audiences, $shared) as $new) {
            yield new ShareRecordCommand($command->record, Audience::fromText($new));
        }
    }
}

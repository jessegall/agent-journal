<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\HandOverRecord;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Commands\RecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Resources\RecordTransferResource;
use Generator;

#[Handles(HandOverRecordCommand::class)]
final readonly class HandOverRecordHandler extends CommandHandler
{
    /**
     * Hands the record over, then shares it with the one who had it.
     *
     * @param  HandOverRecordCommand  $command
     * @return Generator<int, AtomicCommandBatch>
     */
    public function handle(HandOverRecordCommand $command): Generator
    {
        yield $this->atomic(self::stepsOf($command));
    }

    /**
     * The transfer, and the share with the one who had it when that is wanted.
     *
     * @param  HandOverRecordCommand  $command
     * @return Generator<int, RecordShareCommand<mixed>, RecordTransferResource, void>
     */
    private static function stepsOf(HandOverRecordCommand $command): Generator
    {
        $transfer = yield new TransferRecordCommand($command->record, $command->receiver);

        if ($command->staysShared) {
            yield new ShareRecordCommand($command->record, Audience::ofActor($transfer->giverActorId));
        }
    }
}

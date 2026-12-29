<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\HandOverRecordsOf;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\TransferRefused;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use Generator;

#[Handles(HandOverRecordsOfCommand::class)]
final readonly class HandOverRecordsOfHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private RecordOwnerFilter $owners,
        private RecordTypeRegistry $types,
    ) {}

    /**
     * Hands them over one by one, as each keeps who had it, and all of them or none; refused for a type nobody offers
     * and for an owner nobody is.
     *
     * @param  HandOverRecordsOfCommand  $command
     * @return Generator<int, AtomicCommandBatch>
     */
    public function handle(HandOverRecordsOfCommand $command): Generator
    {
        $this->types->findClassOf($command->type)->getOrThrow(TransferRefused::unknownType($command->type));
        $this->actors->findActor($command->owner)->getOrThrow(TransferRefused::unknownReceiver($command->owner));

        yield $this->atomic($this->transfersOf($command));
    }

    /**
     * The transfer of each record.
     *
     * @param  HandOverRecordsOfCommand  $command
     * @return Generator<int, TransferRecordCommand>
     */
    private function transfersOf(HandOverRecordsOfCommand $command): Generator
    {
        foreach ($this->owners->idsOwnedBy($command->type, $command->owner) as $id) {
            yield new TransferRecordCommand(new RecordReference($command->type, $id)->toText(), $command->receiver);
        }
    }
}

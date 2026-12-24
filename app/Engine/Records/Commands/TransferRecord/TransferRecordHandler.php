<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\TransferRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\Exceptions\TransferRefused;
use App\Engine\Records\Models\RecordTransfer;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;

#[Handles(TransferRecordCommand::class)]
final readonly class TransferRecordHandler extends CommandHandler
{
    public function __construct(
        private RecordOwnerFilter $owners,
        private RecordTypeRegistry $types,
        private ActorResolver $actors,
    ) {}

    /**
     * Hands the record over and keeps who had it.
     */
    public function handle(TransferRecordCommand $command, Actor $actor): RecordTransfer
    {
        $reference = RecordReference::fromText($command->record);

        $this->owners->assertOwned($reference, $actor);

        $receiver = $this->actors->findActor($this->types->actorIdOf($command->receiver))
            ->getOrThrow(TransferRefused::unknownReceiver($command->receiver));

        $record = $this->recordOf($reference);
        $giverId = $record->ownerActorId()->getOrElse($actor->actorId());

        $record->handTo($receiver);

        return RecordTransfer::between($actor, $reference, $giverId, $receiver->actorId());
    }

    /**
     * The record; refused for one that does not go over this way.
     */
    private function recordOf(RecordReference $reference): TransferableRecord
    {
        $class = $this->types->classOf($reference->type);
        $record = $this->types->findRecord($reference)->getOrThrow(RecordMissing::of($class));

        if (! $record instanceof TransferableRecord) {
            throw TransferRefused::fixed($reference->toText());
        }

        return $record;
    }
}

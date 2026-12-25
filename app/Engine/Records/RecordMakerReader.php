<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Records\Models\RecordTransfer;

/**
 * Finds who made a record, also after it was handed over.
 */
final readonly class RecordMakerReader
{
    /**
     * The actor that made the record: who gave it away first, or else the one it belongs to.
     */
    public function makerIdOf(RecordReference $record, string $ownerId): string
    {
        return RecordTransfer::query()->firstOf($record)->option()
            ->map(static fn (RecordTransfer $transfer): string => $transfer->giver_actor_id)
            ->getOrElse($ownerId);
    }
}

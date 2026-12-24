<?php

declare(strict_types=1);

namespace App\Engine\Records\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

/**
 * That a record went from one actor to another, as read outside the engine.
 */
#[Generated('resource-shapes')]
final class RecordTransferResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $recordId,
        public readonly string $recordType,
        public readonly string $giverActorId,
        public readonly string $receiverActorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Domain\Artifacts\Enums\PlayTicketType;
use Illuminate\Support\Carbon;

/**
 * A one-time code that opens an address of the door once.
 */
#[Generated('resource-shapes')]
final class ArtifactPlayTicketResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $playingId,
        public readonly string $digest,
        public readonly PlayTicketType $type,
        public readonly string $journalOrigin,
        public readonly string $doorOrigin,
        public readonly Carbon $expiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

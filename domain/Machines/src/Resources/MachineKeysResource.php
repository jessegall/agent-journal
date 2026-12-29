<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

/**
 * What may leave the domain of the journal's keys: the digest of the journal's key.
 */
#[Generated('resource-shapes')]
final class MachineKeysResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $journalKeyDigest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

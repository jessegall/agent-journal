<?php

declare(strict_types=1);

namespace App\Engine\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;

/**
 * The lasting volume of an actor without a project.
 */
#[Generated('resource-shapes')]
final class ScratchVolumeResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $generation,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $format,
    ) {}
}

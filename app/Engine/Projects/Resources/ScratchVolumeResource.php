<?php

declare(strict_types=1);

namespace App\Engine\Projects\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The lasting volume of an actor without a project.
 */
final class ScratchVolumeResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $generation,
    ) {}
}

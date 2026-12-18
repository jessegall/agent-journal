<?php

declare(strict_types=1);

namespace App\Engine\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The lasting volume of an actor without a project.
 */
#[Generated('resource-shapes')]
final class ScratchVolumeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $generation
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $format
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $generation,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $format,
    ) {}
}

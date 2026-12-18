<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A text of the agents' files that was removed, and who removed it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RemovedTextResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $key
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $key,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

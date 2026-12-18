<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A text of the agents' files that was removed, and who removed it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RemovedTextResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $key
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

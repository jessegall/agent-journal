<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A text of the agents' files that was removed, and who removed it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RemovedTextResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}

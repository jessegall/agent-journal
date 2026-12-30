<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An artifact file removal as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ArtifactFileRemovalResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $digest,
        public readonly Carbon $notBefore,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

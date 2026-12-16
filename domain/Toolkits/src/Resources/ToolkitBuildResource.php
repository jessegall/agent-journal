<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Domain\Toolkits\Enums\BuildStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A build as it is sent out: whose choice it builds, its status and version, never its target or lease.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitBuildResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly string $profileName,
        public readonly int $choiceVersion,
        public readonly BuildStatus $status,
        public readonly int $version,
    ) {}
}

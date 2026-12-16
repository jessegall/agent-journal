<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Domain\Toolkits\Enums\BuildStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One attempt of a build as it is sent out: its number and status, never its lease, tags or output.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitAttemptResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly BuildStatus $status,
    ) {}
}

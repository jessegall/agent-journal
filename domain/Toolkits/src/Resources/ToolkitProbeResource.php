<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Domain\Toolkits\Enums\ProbeStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The check of one program as it is sent out: which attempt and program it is and how it ended, never its output.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitProbeResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $attemptNumber,
        public readonly string $probeKey,
        public readonly string $tool,
        public readonly string $alias,
        public readonly ProbeStatus $status,
    ) {}
}

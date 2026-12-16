<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Domain\Toolkits\Enums\CheckStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The check of one program as it is sent out: which attempt and program it is and how it ended, never its output.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitCheckResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly int $attemptNumber,
        public readonly string $checkKey,
        public readonly string $tool,
        public readonly string $alias,
        public readonly CheckStatus $status,
    ) {}
}

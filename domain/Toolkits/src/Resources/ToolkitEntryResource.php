<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A catalogue entry as it is sent out: who it is, its version and a short summary, never its definition.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitEntryResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly EntryType $type,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly int $version,
    ) {}
}

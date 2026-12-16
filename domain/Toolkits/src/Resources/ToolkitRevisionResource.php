<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A revision of a catalogue entry as it is sent out: its number, its name and the digest of its definition.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitRevisionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly string $digest,
    ) {}
}

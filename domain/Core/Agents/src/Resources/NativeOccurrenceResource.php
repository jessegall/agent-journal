<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;
use Domain\Core\Agents\Enums\NativeStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One run of a native child as it is sent out: the child, its host's run and where it stands.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class NativeOccurrenceResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $childActorId,
        public readonly string $hostActorId,
        public readonly string $driverRunId,
        public readonly NativeStatus $status,
    ) {}
}

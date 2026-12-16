<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A delivery of waiting messages as it is sent out: its version and where it stands, never what it holds.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TurnDeliveryResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly TurnDeliveryStatus $status,
    ) {}
}

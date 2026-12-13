<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A record docked in a chat, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DockItemResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $record,
        public readonly bool $isPinned,
        public readonly bool $isWaiting,
        public readonly int $version,
    ) {}
}

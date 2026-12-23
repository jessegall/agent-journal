<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The delivery and version a command can address.
 */
final class TurnDeliveryAddress extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
    ) {}
}

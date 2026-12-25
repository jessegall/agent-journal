<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The membership columns selected together with an inbox.
 */
#[MapName(SnakeCaseMapper::class)]
final class InboxMemberRow extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $createdAt,
        public readonly bool $isHidden,
        public readonly string $openedAt,
        public readonly string $access,
    ) {}
}

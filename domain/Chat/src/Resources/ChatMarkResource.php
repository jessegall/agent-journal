<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use App\Engine\Data\JournalResource;
use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chat mark as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ChatMarkResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly ChatMarkType $type,
        public readonly string $subject,
    ) {}
}

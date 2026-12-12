<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use App\Engine\Data\JournalResource;
use Domain\Core\Inboxes\Enums\Reaction;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A reaction an actor gave a message.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MessageReactionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Reaction $reaction,
    ) {}
}

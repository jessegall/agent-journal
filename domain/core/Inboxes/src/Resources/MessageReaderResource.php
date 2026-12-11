<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A reader of a message as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MessageReaderResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $messageId,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}

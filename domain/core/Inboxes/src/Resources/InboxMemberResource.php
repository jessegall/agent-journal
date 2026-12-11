<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A member of an inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxMemberResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A member of an inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxMemberResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
    ) {}
}

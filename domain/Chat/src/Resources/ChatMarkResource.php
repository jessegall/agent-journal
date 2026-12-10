<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Domain\Chat\Enums\ChatMarkType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A chat mark as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ChatMarkResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly ChatMarkType $type,
        public readonly string $subject,
    ) {}
}

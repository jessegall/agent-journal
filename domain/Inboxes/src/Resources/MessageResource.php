<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use App\Casts\OptionCast;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A message as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MessageResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $body,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $answersMessageId,
    ) {}
}

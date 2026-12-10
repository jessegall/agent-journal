<?php

declare(strict_types=1);

namespace Domain\Inboxes\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An inbox as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class InboxResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
    ) {}
}

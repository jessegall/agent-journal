<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A rule as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RuleResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use Domain\Rules\Enums\RuleStatus;
use Spatie\LaravelData\Data;

/**
 * A rule as it is sent out.
 */
final class RuleResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
    ) {}
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdProperties;

use Spatie\LaravelData\Dto;

/**
 * Two ids held as text without the rule of what they hold.
 */
final class IdsWithoutRules extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string|null $agentId,
    ) {}
}

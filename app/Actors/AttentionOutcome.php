<?php

declare(strict_types=1);

namespace App\Actors;

/**
 * What came of asking an actor for attention: a turn request its runtime accepted, or no runtime to turn request.
 */
final readonly class AttentionOutcome
{
    private function __construct(public string|null $requestId, public int $sequence) {}

    public static function accepted(string $requestId, int $sequence): self
    {
        return new self($requestId, $sequence);
    }

    public static function noRuntime(): self
    {
        return new self(null, 0);
    }
}

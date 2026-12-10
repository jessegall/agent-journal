<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions\Facts;

use App\Deprecated\States\AgentStack;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use Tests\Deprecated\Support\Assertions\Contracts\FactScope;

/**
 * The values a state on a stack saves with its frame, as the stack holds them after a step; none once it is gone.
 */
final readonly class StateFact implements FactScope
{
    public function __construct(private AgentStack $stack, private string $frameId) {}

    public function facts(): array
    {
        foreach ($this->stack->frames() as $frame) {
            if ($frame->id === $this->frameId) {
                return StatePropertyAccess::of($frame->state);
            }
        }

        return [];
    }
}

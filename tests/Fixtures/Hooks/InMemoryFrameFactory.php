<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Stacks\AgentState;
use App\Stacks\Contracts\FrameFactory;
use App\Stacks\Frames\Frame;
use Carbon\CarbonImmutable;
use Tests\Fixtures\Hooks\InMemoryFrameFactory;

/**
 * A frame factory for tests: a pushed state is framed under the key given for its class, or its class name, and new
 * frames are numbered pushed-1, pushed-2 and so on.
 */
final class InMemoryFrameFactory implements FrameFactory
{
    private int $pushedCount = 0;

    /**
     * @param  array<class-string<AgentState>, string>  $keys  the type key each pushed state class is framed under
     */
    public function __construct(private readonly array $keys = []) {}

    public function frameOf(AgentState $state): Frame
    {
        $this->pushedCount++;

        return new Frame(
            "pushed-{$this->pushedCount}",
            $this->keys[$state::class] ?? $state::class,
            $state,
            CarbonImmutable::now(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\ContextSize;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads after how many tokens the context of an agent is compacted.
 */
#[Scoped]
#[Bind(Support\ContextSizeReader::class)]
interface ContextSizeReader
{
    /**
     * The size chosen for the agent, else that of its parent; 0 tokens when nobody chose or reported one.
     */
    public function ofActor(string $actorId): ContextSize;

    /**
     * The size the agent takes without a choice of its own; 0 tokens for one without a parent.
     */
    public function inheritedByActor(string $actorId): ContextSize;
}

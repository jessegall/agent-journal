<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether anything still waits for an agent that a new turn would give it.
 */
#[Scoped]
#[Bind(Support\WaitingNewsReader::class)]
interface WaitingNewsReader
{
    /**
     * Whether the agent holds something to be woken for.
     */
    public function read(string $actorId): bool;
}

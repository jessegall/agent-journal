<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads after how many tokens the context of an agent is compacted.
 */
#[Bind(Support\ContextSizeReader::class)]
interface ContextSizeReader
{
    /**
     * The size chosen for the agent, else that of its parent; 0 when nobody chose one, which leaves it to the driver.
     */
    public function sizeOfActor(string $actorId): int;
}

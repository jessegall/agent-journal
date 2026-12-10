<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\ReviseMemory;

use Domain\Memory\MemoryCommand;

/**
 * Revises one memory. Only EditMemory, FadeMemories run it.
 *
 * @extends MemoryCommand<null>
 *
 * @deprecated
 */
final readonly class ReviseMemoryCommand extends MemoryCommand
{
    public function __construct(public string $memoryId, public string|null $text = null, public int|null $weight = null) {}
}

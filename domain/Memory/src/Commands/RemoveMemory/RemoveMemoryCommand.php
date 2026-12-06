<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\RemoveMemory;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Policies\MemoryPolicy;

/**
 * Removes one of the calling actor's memories and answers its id.
 *
 * @extends MemoryCommand<string>
 */
#[Authorize(MemoryPolicy::class, AccessType::Edit)]
final readonly class RemoveMemoryCommand extends MemoryCommand
{
    public function __construct(public string $memoryId) {}
}

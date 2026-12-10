<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\RemoveMemory;

use App\Support\Data\RecordIdentity;
use Domain\Memory\MemoryCommand;

/**
 * Removes one of the calling actor's memories and answers its id.
 *
 * @extends MemoryCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RemoveMemoryCommand extends MemoryCommand
{
    public function __construct(public string $memoryId) {}
}

<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\EditMemory;

use App\Support\Data\RecordIdentity;
use Domain\Memory\MemoryCommand;

/**
 * Rewrites the text, the weight or both of one of the calling actor's memories at the revision the caller read, and
 * answers its id.
 *
 * @extends MemoryCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class EditMemoryCommand extends MemoryCommand
{
    public function __construct(
        public string $memoryId,
        public int $expectedRevision,
        public string|null $text = null,
        public int|null $weight = null,
    ) {}
}

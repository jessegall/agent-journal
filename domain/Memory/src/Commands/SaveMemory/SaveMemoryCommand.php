<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\SaveMemory;

use App\Support\Data\RecordIdentity;
use Domain\Memory\MemoryCommand;

/**
 * Keeps a memory for the calling actor at a weight and answers its id; sent again under the same request key, the
 * bus answers the first id from its receipt.
 *
 * @extends MemoryCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class SaveMemoryCommand extends MemoryCommand
{
    public function __construct(
        public string $text,
        public int $weight,
    ) {}
}

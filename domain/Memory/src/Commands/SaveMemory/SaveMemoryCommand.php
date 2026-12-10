<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\SaveMemory;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Policies\MemoryPolicy;

/**
 * Keeps a memory for the calling actor at a weight and answers its id; sent again under the same request key, the
 * bus answers the first id from its receipt.
 *
 * @extends MemoryCommand<RecordIdentity>
 */
#[Authorize(MemoryPolicy::class, AccessType::Create)]
final readonly class SaveMemoryCommand extends MemoryCommand
{
    public function __construct(
        public string $text,
        public int $weight,
    ) {}
}

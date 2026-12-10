<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\EditMemory;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Policies\MemoryPolicy;

/**
 * Rewrites the text, the weight or both of one of the calling actor's memories at the revision the caller read, and
 * answers its id.
 *
 * @extends MemoryCommand<RecordIdentity>
 */
#[Authorize(MemoryPolicy::class, AccessType::Update)]
final readonly class EditMemoryCommand extends MemoryCommand
{
    public function __construct(
        public string $memoryId,
        public int $expectedRevision,
        public string|null $text = null,
        public int|null $weight = null,
    ) {}
}

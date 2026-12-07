<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\EditMemory;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Policies\MemoryPolicy;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;

/**
 * Rewrites the text, the weight or both of one of the calling actor's memories at the revision the caller read, and
 * answers its id.
 *
 * @extends MemoryCommand<RecordIdentity>
 */
#[HandledBy(EditMemoryHandler::class)]
#[Authorize(MemoryPolicy::class, AccessType::Edit)]
final readonly class EditMemoryCommand extends MemoryCommand
{
    public function __construct(
        public string $memoryId,
        public int $expectedRevision,
        #[Filled, RequiredWithout('weight')]
        public string|null $text = null,
        #[Between(MemoryWeightLimit::Lightest->value, MemoryWeightLimit::Heaviest->value)]
        public int|null $weight = null,
    ) {}
}

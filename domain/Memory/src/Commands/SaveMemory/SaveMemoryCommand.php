<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\SaveMemory;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Memory\Enums\MemoryWeightLimit;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Models\Memory;
use Domain\Memory\Policies\MemoryPolicy;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Keeps a memory for the calling actor at a weight and answers its id; sent again under the same request key, the
 * bus answers the first id from its receipt.
 *
 * @extends MemoryCommand<RecordIdentity>
 */
#[HandledBy(SaveMemoryHandler::class)]
#[Authorize(MemoryPolicy::class, AccessType::Create)]
final readonly class SaveMemoryCommand extends MemoryCommand
{
    public function __construct(
        #[Required]
        public string $text,
        #[Between(MemoryWeightLimit::Lightest->value, MemoryWeightLimit::Heaviest->value)]
        public int $weight,
    ) {}
}

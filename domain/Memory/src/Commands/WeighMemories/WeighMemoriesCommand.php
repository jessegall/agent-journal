<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\MemoryCommand;
use Domain\Memory\Policies\MemoryPolicy;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Weighs the calling actor's memories again in one go, as its review of them at a context mark asks, and answers the
 * number it weighed; a weight of nought removes a memory at the next compaction.
 *
 * @extends MemoryCommand<int>
 */
#[HandledBy(WeighMemoriesHandler::class)]
#[Authorize(MemoryPolicy::class, AccessType::Edit)]
final readonly class WeighMemoriesCommand extends MemoryCommand
{
    /**
     * @param  list<MemoryWeight>  $weights
     */
    public function __construct(
        #[DataCollectionOf(MemoryWeight::class), Min(1)]
        public array $weights,
    ) {}
}

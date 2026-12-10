<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\WeighMemories;

use App\Projects\Exceptions\ModelMissing;
use Domain\Memory\Commands\Support\MemoryCommandHandler;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Models\Memory;

/**
 * @deprecated
 */
final readonly class WeighMemoriesHandler extends MemoryCommandHandler
{
    /**
     * @throws ModelMissing
     */
    public function handle(WeighMemoriesCommand $command): int
    {
        $weights = $command->weights;

        array_map($this->weigh(...), $weights);

        return count($weights);
    }

    private function weigh(MemoryWeight $weight): void
    {
        Memory::ownedForUpdate($weight->id)->weigh($weight->weight);
    }
}

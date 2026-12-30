<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * What may leave the domain of a press that waits for the program.
 */
#[Generated('resource-shapes')]
final class MachineLineRequestResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $machineId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $machineId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}

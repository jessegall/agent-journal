<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * What may leave the domain of a line for Runs processes.
 */
#[Generated('resource-shapes')]
final class MachineOfferResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $machineId
     * @param  string  $programVersion
     * @param  Option<string>  $name
     * @param  Option<int>  $places
     * @param  Option<int>  $memoryBytes
     * @param  Option<int>  $diskBytes
     * @param  Option<string>  $door
     * @param  Option<string>  $caller
     * @param  Option<string>  $requestedAt
     * @param  Option<string>  $settledAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $protocol
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $machineId,
        public readonly string $programVersion,
        public readonly Option $name,
        public readonly Option $places,
        public readonly Option $memoryBytes,
        public readonly Option $diskBytes,
        public readonly Option $door,
        public readonly Option $caller,
        public readonly Option $requestedAt,
        public readonly Option $settledAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $protocol,
    ) {}
}

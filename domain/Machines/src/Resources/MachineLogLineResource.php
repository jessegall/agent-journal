<?php

declare(strict_types=1);

namespace Domain\Machines\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Machines\Enums\MachineLogType;
use Illuminate\Support\Carbon;

/**
 * One line of the log of the machines.
 */
#[Generated('resource-shapes')]
final class MachineLogLineResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $machineId
     * @param  MachineLogType  $type
     * @param  Option<string>  $door
     * @param  Option<string>  $caller
     * @param  int  $times
     * @param  string  $fingerprint
     * @param  Carbon  $lastAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $name
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $machineId,
        public readonly MachineLogType $type,
        public readonly Option $door,
        public readonly Option $caller,
        public readonly int $times,
        public readonly string $fingerprint,
        public readonly Carbon $lastAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $name,
    ) {}
}

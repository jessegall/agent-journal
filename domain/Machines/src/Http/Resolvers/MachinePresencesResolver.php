<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Data\MachinePresenceData;
use Domain\Machines\Support\MachineStatuses;
use Domain\Machines\Support\VisibleMachines;
use Override;

/**
 * What is up of each listed machine.
 *
 * @implements PageResolver<list<MachinePresenceData>>
 */
final readonly class MachinePresencesResolver implements PageResolver
{
    public function __construct(
        private VisibleMachines $machines,
        private MachineStatuses $statuses,
    ) {}

    /**
     * One presence for each machine.
     */
    #[Override]
    public function resolve(): array
    {
        return $this->machines->read()->map($this->statuses->of(...))->values()->all();
    }
}

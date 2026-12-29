<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Data\MachineRowData;
use Domain\Machines\Support\MachineRows;
use Domain\Machines\Support\VisibleMachines;
use Override;

/**
 * The machines the viewer lists.
 *
 * @implements PageResolver<list<MachineRowData>>
 */
final readonly class MachinesResolver implements PageResolver
{
    public function __construct(
        private VisibleMachines $machines,
        private MachineRows $rows,
    ) {}

    /**
     * A row for each machine.
     */
    #[Override]
    public function resolve(): array
    {
        return $this->machines->read()->map($this->rows->rowOf(...))->values()->all();
    }
}

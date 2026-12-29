<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Data\MachineLinesData;
use Domain\Machines\Support\MachineLines;
use Override;

/**
 * The lines and the request of a new machine.
 *
 * @implements PageResolver<MachineLinesData>
 */
final readonly class NewMachineLinesResolver implements PageResolver
{
    public function __construct(
        private MachineLines $lines,
    ) {}

    /**
     * What waits for a machine the viewer has not yet.
     */
    #[Override]
    public function resolve(): MachineLinesData
    {
        return $this->lines->ofNew();
    }
}

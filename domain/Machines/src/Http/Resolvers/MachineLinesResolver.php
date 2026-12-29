<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineLinesData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineLines;
use Override;

/**
 * The lines and the request of the machine of the address.
 *
 * @implements PageResolver<MachineLinesData>
 */
final readonly class MachineLinesResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private MachineShowRequest $request,
        private MachineLines $lines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Machine::class, $this->request->machine()->id);
    }

    /**
     * What waits for it.
     */
    #[Override]
    public function resolve(): MachineLinesData
    {
        $machine = $this->request->machine()->asResource();

        return $this->lines->of($machine);
    }
}

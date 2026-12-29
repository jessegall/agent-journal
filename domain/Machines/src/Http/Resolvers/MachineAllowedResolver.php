<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineAllowedData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRows;
use Override;

/**
 * What the machine of the address allows.
 *
 * @implements PageResolver<MachineAllowedData>
 */
final readonly class MachineAllowedResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private MachineShowRequest $request,
        private MachineRows $rows,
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
     * Its limits and what stands around a run.
     */
    #[Override]
    public function resolve(): MachineAllowedData
    {
        return $this->rows->allowedOf($this->request->machine());
    }
}

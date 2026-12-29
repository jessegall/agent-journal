<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineNameData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRows;
use Override;

/**
 * The name of the machine of the address.
 *
 * @implements PageResolver<MachineNameData>
 */
final readonly class MachineNameResolver implements PageResolver, PlacedResolver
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
     * Its name and the button that renames it.
     */
    #[Override]
    public function resolve(): MachineNameData
    {
        return $this->rows->nameOf($this->request->machine());
    }
}

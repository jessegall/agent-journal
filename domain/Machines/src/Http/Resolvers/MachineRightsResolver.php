<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineRightsData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRows;
use Override;

/**
 * The rights of the machine of the address.
 *
 * @implements PageResolver<MachineRightsData>
 */
final readonly class MachineRightsResolver implements PageResolver, PlacedResolver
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
     * Both rights and their buttons.
     */
    #[Override]
    public function resolve(): MachineRightsData
    {
        return $this->rows->rightsOf($this->request->machine());
    }
}

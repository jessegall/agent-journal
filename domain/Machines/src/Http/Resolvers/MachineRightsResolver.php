<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineRightsData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Http\Resolvers\Concerns\PlacedOnShownMachine;
use Domain\Machines\Support\MachineRows;
use Override;

/**
 * The rights of the machine of the address.
 *
 * @implements PageResolver<MachineRightsData>
 */
final readonly class MachineRightsResolver implements PageResolver, PlacedResolver
{
    use PlacedOnShownMachine;

    public function __construct(
        private MachineShowRequest $request,
        private MachineRows $rows,
    ) {}

    /**
     * Both rights and their buttons.
     */
    #[Override]
    public function resolve(): MachineRightsData
    {
        return $this->rows->rightsOf($this->request->machine());
    }
}

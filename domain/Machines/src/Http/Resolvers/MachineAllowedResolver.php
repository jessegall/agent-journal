<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachineAllowedData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Http\Resolvers\Concerns\PlacedOnShownMachine;
use Domain\Machines\Support\MachineRows;
use Override;

/**
 * What the machine of the address allows.
 *
 * @implements PageResolver<MachineAllowedData>
 */
final readonly class MachineAllowedResolver implements PageResolver, PlacedResolver
{
    use PlacedOnShownMachine;

    public function __construct(
        private MachineShowRequest $request,
        private MachineRows $rows,
    ) {}

    /**
     * Its limits and what stands around a run.
     */
    #[Override]
    public function resolve(): MachineAllowedData
    {
        return $this->rows->allowedOf($this->request->machine());
    }
}

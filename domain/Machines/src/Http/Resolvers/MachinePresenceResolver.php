<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Machines\Data\MachinePresenceData;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineStatuses;
use Override;

/**
 * What is up of the machine of the address.
 *
 * @implements PageResolver<MachinePresenceData>
 */
final readonly class MachinePresenceResolver implements PageResolver, PlacedResolver
{
    public function __construct(
        private MachineShowRequest $request,
        private MachineStatuses $statuses,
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
     * Its presence for each right.
     */
    #[Override]
    public function resolve(): MachinePresenceData
    {
        return $this->statuses->of($this->request->machine());
    }
}

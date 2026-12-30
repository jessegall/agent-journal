<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers\Concerns;

use App\Engine\Records\RecordReference;
use Domain\Machines\Models\Machine;
use Override;

/**
 * Places a value of a machine's page at the machine of the address, for a resolver with the page's request.
 */
trait PlacedOnShownMachine
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Machine::class, $this->request->machine()->id);
    }
}

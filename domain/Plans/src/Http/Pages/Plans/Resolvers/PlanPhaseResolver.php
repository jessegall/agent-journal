<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\View\PhaseReaderRead;

/** @extends Resolver<PhaseReaderData|null> */
final class PlanPhaseResolver extends Resolver
{
    public function __construct(
        private readonly PhaseRequest $request,
        private readonly PhaseReaderRead $reader,
    ) {}

    public function resolve(): PhaseReaderData|null
    {
        if (! $this->request->routeIs('plans.phase')) {
            return null;
        }

        return $this->reader->read($this->request);
    }
}

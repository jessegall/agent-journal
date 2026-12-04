<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\View\PhaseReaderRead;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<Lazy|Optional>
 */
final class PlanPhaseResolver extends Resolver
{
    public function __construct(
        private readonly PhaseRequest $request,
        private readonly PhaseReaderRead $reader,
    ) {}

    public function resolve(): Lazy|Optional
    {
        if (! $this->request->routeIs('plans.phase')) {
            return Optional::create();
        }

        return Lazy::closure($this->read(...));
    }

    private function read(): PhaseReaderData
    {
        return $this->reader->read($this->request);
    }
}

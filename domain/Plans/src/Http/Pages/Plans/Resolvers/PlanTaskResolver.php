<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Http\View\PlanTaskRead;
use Domain\Plans\Http\View\PlanTaskView;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<Lazy|Optional>
 */
final class PlanTaskResolver extends Resolver
{
    public function __construct(
        private readonly PlanTaskRequest $request,
        private readonly PlanTaskRead $reader,
    ) {}

    public function resolve(): Lazy|Optional
    {
        if (! $this->request->routeIs('plans.plan-task')) {
            return Optional::create();
        }

        return Lazy::closure($this->read(...));
    }

    private function read(): PlanTaskView
    {
        return $this->reader->read($this->request);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Http\View\PlanTaskRead;
use Domain\Plans\Http\View\PlanTaskView;

/** @extends Resolver<PlanTaskView|null> */
final class PlanTaskResolver extends Resolver
{
    public function __construct(
        private readonly PlanTaskRequest $request,
        private readonly PlanTaskRead $reader,
    ) {}

    public function resolve(): PlanTaskView|null
    {
        if (! $this->request->routeIs('plans.plan-task')) {
            return null;
        }

        return $this->reader->read($this->request);
    }
}

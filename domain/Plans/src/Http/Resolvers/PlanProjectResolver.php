<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Resolvers;

use App\Http\Resolvers\Projects\DestinationProjectResolver;
use App\Projects\Contracts\ProjectDestination;
use Domain\Plans\Http\Requests\CreatePlanRequest;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The project a new plan goes to.
 */
#[Scoped]
final class PlanProjectResolver extends DestinationProjectResolver
{
    public function __construct(private readonly CreatePlanRequest $request, ProjectDestination $destination)
    {
        parent::__construct($destination);
    }

    protected function selectedProject(): Option
    {
        return $this->request->selectedProject();
    }
}

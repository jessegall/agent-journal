<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Http\Resolvers\Projects\DestinationProjectResolver;
use App\Projects\Contracts\ProjectDestination;
use Domain\Tasks\Http\Requests\CreateTaskRequest;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The project a new task goes to.
 */
#[Scoped]
final class TaskProjectResolver extends DestinationProjectResolver
{
    public function __construct(private readonly CreateTaskRequest $request, ProjectDestination $destination)
    {
        parent::__construct($destination);
    }

    protected function selectedProject(): Option
    {
        return $this->request->selectedProject();
    }
}

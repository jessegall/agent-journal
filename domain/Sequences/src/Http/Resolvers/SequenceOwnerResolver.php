<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Resolvers;

use App\Deprecated\Http\Resolvers\Projects\DestinationOwnerResolver;
use App\Deprecated\Projects\Contracts\ProjectDestination;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The owner a new sequence goes to.
 */
#[Scoped]
final class SequenceOwnerResolver extends DestinationOwnerResolver
{
    public function __construct(private readonly SaveSequenceRequest $request, ProjectDestination $destination)
    {
        parent::__construct($destination);
    }

    protected function selectedProject(): Option
    {
        return $this->request->selectedProject();
    }
}

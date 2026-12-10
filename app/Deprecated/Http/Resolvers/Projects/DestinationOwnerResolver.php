<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Projects;

use App\Deprecated\Projects\Contracts\ProjectDestination;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Support\Resolver\AbstractResolver;
use PhpOption\Option;

/**
 * The owner of a create that may be global: the project or Global its dialog chose, or the one selected. Each create
 * names the request its dialog sends.
 *
 * @extends AbstractResolver<ProjectOwner>
 */
abstract class DestinationOwnerResolver extends AbstractResolver
{
    /**
     * Reads the owner from the project the subclass names.
     */
    public function __construct(private readonly ProjectDestination $destination) {}

    /**
     * The project id or Global the dialog's Project field sent; none when the dialog showed no field.
     *
     * @return Option<string>
     */
    abstract protected function selectedProject(): Option;

    protected function resolveValue(): ProjectOwner
    {
        return $this->destination->ownerFor($this->selectedProject());
    }
}

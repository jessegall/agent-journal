<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Projects;

use App\Deprecated\Projects\Contracts\ProjectDestination;
use App\Deprecated\Support\Resolver\AbstractResolver;
use PhpOption\Option;

/**
 * The id of the project a create goes to: the one its dialog chose, or the one selected. Each create names the request
 * its dialog sends.
 *
 * @extends AbstractResolver<string>
 */
abstract class DestinationProjectResolver extends AbstractResolver
{
    /**
     * Reads the destination project the subclass names.
     */
    public function __construct(private readonly ProjectDestination $destination) {}

    /**
     * The project id the dialog's Project field sent; none when the dialog showed no field.
     *
     * @return Option<string>
     */
    abstract protected function selectedProject(): Option;

    protected function resolveValue(): string
    {
        return $this->destination->projectFor($this->selectedProject());
    }
}

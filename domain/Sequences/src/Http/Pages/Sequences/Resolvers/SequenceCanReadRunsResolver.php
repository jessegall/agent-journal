<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Actors\Contracts\ActorVisibility;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether the caller may read every owner's runs, so the Runs view is offered.
 *
 * @extends Resolver<bool>
 */
#[Scoped]
final class SequenceCanReadRunsResolver extends Resolver
{
    public function __construct(private readonly ActorVisibility $visibility) {}

    protected function resolveValue(): bool
    {
        return $this->visibility->canReadAcrossOwners();
    }
}

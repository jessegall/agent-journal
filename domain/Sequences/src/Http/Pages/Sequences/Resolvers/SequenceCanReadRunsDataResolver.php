<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences\Resolvers;

use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether the caller may read every owner's runs, so the Runs view is offered.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SequenceCanReadRunsDataResolver extends PageDataResolver
{
    public function __construct(private readonly ActorVisibility $visibility) {}

    protected function resolveValue(): bool
    {
        return $this->visibility->canReadAcrossOwners();
    }
}

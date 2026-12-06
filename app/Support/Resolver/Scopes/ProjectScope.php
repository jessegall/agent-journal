<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the project its source gives, through the model's inProject predicate, which reads Global as
 * Global and never as every project.
 */
readonly class ProjectScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'inProject';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Project::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, ProjectOwner::class);
    }
}

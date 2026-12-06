<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ProjectSubject;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the project its source gives, or of Global when it gives Global.
 */
readonly class ProjectScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return ProjectSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Project::class);
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        /**
         * @var class-string<ProjectSubject> $subject the catalogue has checked it implements the contract
         */
        $this->restrictBySource($query, $context, ProjectOwner::class, $subject::restrictToProject(...));
    }
}

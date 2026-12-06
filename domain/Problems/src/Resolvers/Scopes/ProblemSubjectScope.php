<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Domain\Problems\Data\ProblemSubject;

final readonly class ProblemSubjectScope implements SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'subject';
    }

    public function predicate(): string
    {
        return 'activeFor';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, ProblemSubject::class);
    }
}

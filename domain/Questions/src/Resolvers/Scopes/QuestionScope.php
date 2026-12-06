<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Domain\Questions\Models\Question;

/**
 * Keeps the records of the question its source gives, such as its answer notice, through the model's ofQuestion
 * predicate.
 */
final readonly class QuestionScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'ofQuestion';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Question::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}

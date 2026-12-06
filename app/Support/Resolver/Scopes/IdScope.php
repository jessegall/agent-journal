<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records with the id, or the ids, its source gives.
 */
final readonly class IdScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SubjectResolver::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string', self::restrictToId(...));
    }

    /**
     * @param  JournalBuilder<*>  $query
     */
    private static function restrictToId(JournalBuilder $query, string $id): void
    {
        $query->whereKey(strtolower($id));
    }
}

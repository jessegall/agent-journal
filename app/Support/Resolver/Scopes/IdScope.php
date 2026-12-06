<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use PhpOption\Option;

/**
 * Keeps the record with the id its source gives, by the model's own key, so it fits every model.
 */
final readonly class IdScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return '';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->whereKey($this->idIn($context)->getOrElse([]));
    }

    /**
     * The id its source gives in the running entry, as keys are written.
     *
     * @return Option<string>
     */
    public function idIn(ResolverContext $context): Option
    {
        return $this->sourceValue($context, 'string')->map(strtolower(...));
    }
}

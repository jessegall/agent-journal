<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\SourcedScope;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use PhpOption\Option;

/**
 * Keeps the record with the id its source gives, by the model's own key, so it fits every model.
 *
 * @deprecated
 */
final readonly class IdScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return '';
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

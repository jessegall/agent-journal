<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records whose ids are in the list its source gives, by the model's own key, so it fits every model.
 */
final readonly class IdListScope implements SourcedScope
{
    use RestrictsBySourceValue;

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
        $ids = $this->sourceValue($context, 'array')->getOrElse([]);

        $query->whereKey(array_map(strtolower(...), $ids));
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Inboxes\Models\Inbox;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the inbox its source gives, such as its members, through the model's ofInbox predicate.
 */
final readonly class InboxScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'ofInbox';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Inbox::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}

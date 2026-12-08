<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Inboxes\Models\Inbox;
use App\Models\Support\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the inbox its source gives, such as its members, through the model's forInbox predicate.
 */
final readonly class InboxScope implements ClassScope, SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'inboxId';
    }

    public function predicate(): string
    {
        return 'forInbox';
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

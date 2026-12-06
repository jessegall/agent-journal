<?php

declare(strict_types=1);

namespace App\Resolvers\Bus\Scopes;

use App\Bus\Routines\UpdateMessage;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use App\Support\Resolver\Scopes\EntryValue;

final readonly class RoutineUpdateMessageScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public EntryValue $source) {}

    public function predicate(): string
    {
        return 'forMessage';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, UpdateMessage::class);
    }
}

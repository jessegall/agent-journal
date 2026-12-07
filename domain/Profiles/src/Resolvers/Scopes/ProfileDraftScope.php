<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Sessions\Support\StartProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the draft of the profile its source names, the profile of what the method is handed when it names none.
 */
final readonly class ProfileDraftScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'ofProfile';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, StartProfileKey::class);
    }

    protected static function conventionalPath(): string
    {
        return 'profile';
    }
}

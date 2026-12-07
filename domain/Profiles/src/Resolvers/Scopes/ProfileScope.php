<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingSourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;
use Exception;

/**
 * Keeps the profile of the key its source names, the profile of what the method is handed when it names none; a key
 * no profile has is refused as ProfileMissing.
 */
final readonly class ProfileScope implements RefusingSourcedScope
{
    use RestrictsBySourceValue;

    public function predicate(): string
    {
        return 'withKey';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, StartProfileKey::class);
    }

    public function missing(ResolverContext $context): Exception
    {
        $key = $this->sourceValue($context, StartProfileKey::class)->get();

        return ProfileMissing::for($key);
    }

    protected static function conventionalPath(): string
    {
        return 'profile';
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The IntegrationAccount records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, IntegrationAccount>
 */
class IntegrationAccountResolver extends ModelResolver
{
    /**
     * @return class-string<IntegrationAccount>
     */
    public static function modelClass(): string
    {
        return IntegrationAccount::class;
    }

    /**
     * The owner's GitHub account, when one is connected.
     *
     * @return ScopedRecordSelection<IntegrationAccount>
     */
    public static function githubFor(ActorReference $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner)->of(IntegrationProvider::Github));
    }
}

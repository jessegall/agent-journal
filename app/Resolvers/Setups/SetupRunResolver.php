<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Setups\Generated\SetupRunResolverMakers;
use App\Setups\Models\SetupRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SetupRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SetupRun>
 */
class SetupRunResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SetupRunResolverMakers<T>
     */
    use SetupRunResolverMakers;

    /**
     * The acting owner's run.
     *
     * @return SetupRunResolver<SetupRun>
     */
    public static function ofOwner(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOfOwner($query, $id));
    }

    /**
     * @param  JournalBuilder<SetupRun>  $query
     */
    private static function readOfOwner(JournalBuilder $query, string $id): SetupRun
    {
        return $query->whereKey($id)->firstOrFail();
    }

    /**
     * The keys of the setups the acting owner already has a run of.
     *
     * @return SetupRunResolver<list<string>>
     */
    public static function setupKeysOfOwner(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readSetupKeysOfOwner($query));
    }

    /**
     * @param  JournalBuilder<SetupRun>  $query
     * @return list<string>
     */
    private static function readSetupKeysOfOwner(JournalBuilder $query): array
    {
        return array_values($query->limit(SetupRun::MOST_SETUPS)->pluck('setup_key')->all());
    }

    /**
     * The ids of the acting owner's runs still open, neither set aside nor finished, in the order the Setups list shows.
     *
     * @return SetupRunResolver<list<string>>
     */
    public static function openRunIdsOfOwner(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOpenRunIdsOfOwner($query));
    }

    /**
     * @param  JournalBuilder<SetupRun>  $query
     * @return list<string>
     */
    private static function readOpenRunIdsOfOwner(JournalBuilder $query): array
    {
        $runs = $query->stillOpen()->inSetupOrder()->limit(SetupRun::MOST_SETUPS);

        return array_values($runs->pluck('id')->all());
    }

    /**
     * The acting owner's run, locked for its change.
     *
     * @return SetupRunResolver<SetupRun>
     */
    public static function ofOwnerLocked(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOfOwnerLocked($query, $id));
    }

    /**
     * @param  JournalBuilder<SetupRun>  $query
     */
    private static function readOfOwnerLocked(JournalBuilder $query, string $id): SetupRun
    {
        return $query->locked()->whereKey($id)->firstOrFail();
    }
}

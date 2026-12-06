<?php

declare(strict_types=1);

namespace App\Resolvers\Setups;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Setups\Generated\SetupRunResolverMakers;
use App\Setups\Models\SetupRun;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SetupRun records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SetupRunResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SetupRun>
 *
 * @method static SetupRunResolver<SetupRun> & RecordResolver<SetupRun> oneById(string $id)
 * @method static SetupRunResolver<Option<SetupRun>> & OptionResolver<SetupRun> optionalById(string $id)
 * @method static SetupRunResolver<Collection<int, SetupRun>> & CollectionResolver<SetupRun> manyById(string ...$ids)
 * @method static SetupRunResolver<LengthAwarePaginator<int, SetupRun>> & PaginatorResolver<SetupRun> pageById(RecordPage $page, string ...$ids)
 * @method static SetupRunResolver<SetupRun> ofOwner(string $id)
 * @method static SetupRunResolver<list<string>> setupKeysOfOwner()
 * @method static SetupRunResolver<list<string>> openRunIdsOfOwner()
 * @method static SetupRunResolver<SetupRun> ofOwnerLocked(string $id)
 */
class SetupRunResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeOfOwner(string $id): self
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
    protected static function scopeSetupKeysOfOwner(): self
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
    protected static function scopeOpenRunIdsOfOwner(): self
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
    protected static function scopeOfOwnerLocked(string $id): self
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

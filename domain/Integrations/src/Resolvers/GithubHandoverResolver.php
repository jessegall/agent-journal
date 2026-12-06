<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\Generated\GithubHandoverResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The GithubHandover records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GithubHandoverResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<GithubHandover>
 *
 * @method static GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover> oneById(string $id)
 * @method static GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover> optionalById(string $id)
 * @method static GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover> manyById(string ...$ids)
 * @method static GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<GithubHandover, GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>, GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>, GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>, GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>> waitingOn(string $codeDigest)
 * @method static ScopedRecords<GithubHandover, GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>, GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>, GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>, GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>> waitingByDigest(string $codeDigest)
 * @method static GithubHandoverResolver<bool> isWaitingFor(string $codeDigest)
 */
class GithubHandoverResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use GithubHandoverResolverMakers<T>
     */
    use GithubHandoverResolverMakers;

    /**
     * The live handover waiting on the code of this digest; none when no handover waits on it.
     *
     * @return ScopedRecords<GithubHandover, GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>, GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>, GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>, GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>>
     */
    protected static function scopeWaitingOn(string $codeDigest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
    }

    /**
     * The live handover waiting on the code of this digest, whoever asked for it, locked for its handover.
     *
     * @return ScopedRecords<GithubHandover, GithubHandoverResolver<GithubHandover> & RecordResolver<GithubHandover>, GithubHandoverResolver<Option<GithubHandover>> & OptionResolver<GithubHandover>, GithubHandoverResolver<Collection<int, GithubHandover>> & CollectionResolver<GithubHandover>, GithubHandoverResolver<LengthAwarePaginator<int, GithubHandover>> & PaginatorResolver<GithubHandover>>
     */
    protected static function scopeWaitingByDigest(string $codeDigest): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->acrossActors()->waitingOn($codeDigest));
    }

    /**
     * Whether a live handover waits on the code of this digest, so its script may be served.
     *
     * @return GithubHandoverResolver<bool>
     */
    protected static function scopeIsWaitingFor(string $codeDigest): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsWaitingFor($query, $codeDigest));
    }

    /**
     * @param  JournalBuilder<GithubHandover>  $query
     */
    private static function readIsWaitingFor(JournalBuilder $query, string $codeDigest): bool
    {
        return $query->acrossActors()->waitingOn($codeDigest)->exists();
    }
}

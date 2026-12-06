<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareResolverMakers;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListFilters;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Share records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Share>
 *
 * @method static ShareResolver<Share> & RecordResolver<Share> oneById(string $id)
 * @method static ShareResolver<Option<Share>> & OptionResolver<Share> optionalById(string $id)
 * @method static ShareResolver<Collection<int, Share>> & CollectionResolver<Share> manyById(string ...$ids)
 * @method static ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> pastDeadline(int $most)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> proposal(string $id)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> liveFor(RecordIdentity $root)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> listPage(ShareListFilters $filters, int $records)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> byId(string $id)
 * @method static ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>> grantedBy(string $ownerUserId, string $id)
 * @method static ShareResolver<list<string>> reopenableConfigurations()
 * @method static ShareResolver<bool> hasAnyLiveOn(string $configurationId)
 * @method static ShareResolver<int> proposedCount()
 * @method static ShareResolver<list<Share>> proposedBy(ActorReference $requester)
 * @method static ShareResolver<int> liveCount()
 * @method static ShareResolver<list<Share>> openProposalsFor(RecordIdentity $root)
 * @method static ShareResolver<Option<Share>> forTokenDigest(string $digest)
 * @method static ShareResolver<list<Share>> lockedAwaitingGatewayOf(string $configurationId)
 * @method static ShareResolver<list<Share>> lockedOpenOf(string $configurationId)
 * @method static ShareResolver<list<Share>> lockedPendingOf(string $configurationId)
 * @method static ShareResolver<array<string, int>> liveScopeVersions(list<string> $ids)
 * @method static ShareResolver<list<Share>> openOf(string $configurationId)
 */
class ShareResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareResolverMakers<T>
     */
    use ShareResolverMakers;

    /**
     * The proposals and live shares whose deadline has passed but whose state has not caught up, oldest first and locked, at most the given number.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopePastDeadline(int $most): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->pastDeadline()
            ->oldestFirst()
            ->limit($most));
    }

    /**
     * The unexpired proposal of this id, locked until the transaction ends.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeProposal(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($id)
            ->proposedNow())
            ->refusing(ShareProposalUnavailable::for($id));
    }

    /**
     * The newest live, unexpired share of the root, if it has one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeLiveFor(RecordIdentity $root): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRoot($root)->liveNow()->newestFirst());
    }

    /**
     * One page of shares and proposals, newest first, narrowed by the owner's filters; one more row than the page holds is read so the caller knows whether another page follows.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeListPage(ShareListFilters $filters, int $records): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->newestFirst()
            ->filteredBy($filters)
            ->limit($records + 1));
    }

    /**
     * The share of this id, if there is one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeById(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The share of this id granted by the owner, if there is one.
     *
     * @return ScopedRecords<Share, ShareResolver<Share> & RecordResolver<Share>, ShareResolver<Option<Share>> & OptionResolver<Share>, ShareResolver<Collection<int, Share>> & CollectionResolver<Share>, ShareResolver<LengthAwarePaginator<int, Share>> & PaginatorResolver<Share>>
     */
    protected static function scopeGrantedBy(string $ownerUserId, string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($id)
            ->grantedByOwner($ownerUserId));
    }

    /**
     * The gateway configurations that serve at least one share still live and unexpired: what a new supervisor run
     * opens again. Proposals and ended shares never open a tunnel.
     *
     * @return ShareResolver<list<string>>
     */
    protected static function scopeReopenableConfigurations(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readReopenableConfigurations($query));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<string>
     */
    private static function readReopenableConfigurations(JournalBuilder $query): array
    {
        $configurationIds = $query
            ->liveNow()
            ->throughGateway()
            ->limit(Share::LIVE_LIMIT)
            ->pluck('share_gateway_configuration_id')
            ->all();

        $ids = array_map(strval(...), $configurationIds);
        $unique = array_unique($ids);

        return array_values($unique);
    }

    /**
     * Whether any live, unexpired share is served by the configuration.
     *
     * @return ShareResolver<bool>
     */
    protected static function scopeHasAnyLiveOn(string $configurationId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasAnyLiveOn($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     */
    private static function readHasAnyLiveOn(JournalBuilder $query, string $configurationId): bool
    {
        return $query->liveNow()->servedBy($configurationId)->exists();
    }

    /**
     * How many unexpired proposals the installation holds now; counted under the installation lock.
     *
     * @return ShareResolver<int>
     */
    protected static function scopeProposedCount(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readProposedCount($query));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     */
    private static function readProposedCount(JournalBuilder $query): int
    {
        return $query->proposedNow()->count();
    }

    /**
     * The actor's newest proposals, whatever became of them.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeProposedBy(ActorReference $requester): self
    {
        return new self(static fn (JournalBuilder $query) => self::readProposedBy($query, $requester));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readProposedBy(JournalBuilder $query, ActorReference $requester): array
    {
        return array_values(
            $query->requestedBy($requester)->newestFirst()->limit(Share::PROPOSED_LIMIT)->get()->all(),
        );
    }

    /**
     * How many live, unexpired shares the installation holds now, whatever their state column has caught up with;
     * counted under the installation lock.
     *
     * @return ShareResolver<int>
     */
    protected static function scopeLiveCount(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLiveCount($query));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     */
    private static function readLiveCount(JournalBuilder $query): int
    {
        return $query->liveNow()->count();
    }

    /**
     * The open proposals of the root, newest first.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeOpenProposalsFor(RecordIdentity $root): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOpenProposalsFor($query, $root));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readOpenProposalsFor(JournalBuilder $query, RecordIdentity $root): array
    {
        $shares = $query->ofRoot($root)->proposedNow()->newestFirst()->limit(Share::PROPOSED_LIMIT)->get();

        return array_values($shares->all());
    }

    /**
     * The share a token digest opens, with only its id, state, scope version and deadline: the one query the share
     * bridge runs, as the system, before any read.
     *
     * @return ShareResolver<Option<Share>>
     */
    protected static function scopeForTokenDigest(string $digest): self
    {
        return new self(static fn (JournalBuilder $query) => self::readForTokenDigest($query, $digest));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return Option<Share>
     */
    private static function readForTokenDigest(JournalBuilder $query, string $digest): Option
    {
        $share = $query->acrossProjects()->openedByDigest($digest)->first([
            'id',
            'status',
            'scope_version',
            'expires_at',
        ]);

        return Option::fromValue(
            $share,
        );
    }

    /**
     * The configuration's unexpired shares waiting for their gateway or failed on it, by id and locked.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeLockedAwaitingGatewayOf(string $configurationId): self
    {
        return new self(
            static fn (JournalBuilder $query) => self::readLockedAwaitingGatewayOf($query, $configurationId),
        );
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readLockedAwaitingGatewayOf(JournalBuilder $query, string $configurationId): array
    {
        $shares = $query->locked()
            ->servedBy($configurationId)
            ->awaitingGateway()
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT)
            ->get();

        return array_values($shares->all());
    }

    /**
     * Every share the configuration's gateway serves that has not ended, whatever its deadline, by id and locked.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeLockedOpenOf(string $configurationId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedOpenOf($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readLockedOpenOf(JournalBuilder $query, string $configurationId): array
    {
        $shares = $query->locked()
            ->servedBy($configurationId)
            ->stillOpen()
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT)
            ->get();

        return array_values($shares->all());
    }

    /**
     * The configuration's pending shares, by id and locked.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeLockedPendingOf(string $configurationId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedPendingOf($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readLockedPendingOf(JournalBuilder $query, string $configurationId): array
    {
        $shares = $query->locked()
            ->servedBy($configurationId)
            ->inState(ShareStatus::Pending)
            ->oldestFirst()
            ->limit(Share::LIVE_LIMIT)
            ->get();

        return array_values($shares->all());
    }

    /**
     * The current scope version of each of these shares that is live and unexpired, by share id.
     *
     * @param  list<string>  $ids
     * @return ShareResolver<array<string, int>>
     */
    protected static function scopeLiveScopeVersions(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLiveScopeVersions($query, $ids));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    private static function readLiveScopeVersions(JournalBuilder $query, array $ids): array
    {
        return $query->whereKey($ids)->liveNow()->pluck('scope_version', 'id')->map(
            fn (mixed $version) => (int) $version,
        )->all();
    }

    /**
     * Every share the configuration's gateway serves that has not ended, whatever its deadline, by id: what disabling
     * the gateway would revoke.
     *
     * @return ShareResolver<list<Share>>
     */
    protected static function scopeOpenOf(string $configurationId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOpenOf($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readOpenOf(JournalBuilder $query, string $configurationId): array
    {
        $shares = $query->servedBy($configurationId)->stillOpen()->oldestFirst()->limit(Share::LIVE_LIMIT)->get();

        return array_values($shares->all());
    }
}

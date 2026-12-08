<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Exceptions\ShareUnavailable;
use App\Resolvers\Sharing\Scopes\ShareResolverScopes;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareListSelection;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Share records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Share>
 */
class ShareResolver extends ModelResolver
{
    use ShareResolverScopes;

    /**
     * @return class-string<Share>
     */
    public static function modelClass(): string
    {
        return Share::class;
    }

    /**
     * The Share of the id; a missing one is refused by name.
     *
     * @return ShareResolver<Share>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Share of the id, or none.
     *
     * @return ShareResolver<Option<Share>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Share of the ids, in key order; a missing one is refused by name.
     *
     * @return ShareResolver<Collection<int, Share>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The unexpired proposal of this id, locked until the transaction ends.
     *
     * @return ScopedRecordSelection<Share>
     */
    public static function proposedWithId(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($id)
            ->proposedNow())
            ->refusing(ShareProposalUnavailable::for($id));
    }

    /**
     * Whether a live share approves a member that targets the record.
     *
     * @return ShareResolver<bool>
     */
    public static function isApprovedMember(RecordIdentity $record): self
    {
        return self::reading(static fn (JournalBuilder $query) => $query->approvingMember($record)->exists());
    }

    /**
     * The newest live, unexpired share of the root, if it has one.
     *
     * @return ScopedRecordSelection<Share>
     */
    public static function liveFor(RecordIdentity $root): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofRoot($root)->liveNow()->newestFirst());
    }

    /**
     * One page of shares and proposals, newest first, narrowed by the owner's filters; one more row than the page holds is read so the caller knows whether another page follows.
     *
     * @return ScopedRecordSelection<Share>
     */
    public static function filteredNewestFirst(ShareListSelection $filters, int $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->newestFirst()
            ->filteredBy($filters)
            ->limit($records + 1));
    }

    /**
     * The share of this id granted by the owner, if there is one.
     *
     * @return ScopedRecordSelection<Share>
     */
    public static function grantedBy(string $ownerUserId, string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->whereKey($id)
            ->grantedByOwner($ownerUserId));
    }

    /**
     * Whether any live, unexpired share is served by the configuration.
     *
     * @return ShareResolver<bool>
     */
    public static function hasAnyLiveOn(string $configurationId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasAnyLiveOn($query, $configurationId));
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
    public static function proposedCount(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readProposedCount($query));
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
    public static function proposedBy(ActorReference $requester): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readProposedBy($query, $requester));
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
    public static function liveCount(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLiveCount($query));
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
    public static function openProposalsFor(RecordIdentity $root): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenProposalsFor($query, $root));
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
    public static function forTokenDigest(string $digest): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForTokenDigest($query, $digest));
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
     * Every share the configuration's gateway serves that has not ended, whatever its deadline, by id: what disabling
     * the gateway would revoke.
     *
     * @return ShareResolver<list<Share>>
     */
    public static function openFor(string $configurationId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenFor($query, $configurationId));
    }

    /**
     * @param  JournalBuilder<Share>  $query
     * @return list<Share>
     */
    private static function readOpenFor(JournalBuilder $query, string $configurationId): array
    {
        $shares = $query->servedBy($configurationId)->stillOpen()->oldestFirst()->limit(Share::LIVE_LIMIT)->get();

        return array_values($shares->all());
    }

    protected static function missing(string $id): Exception
    {
        return ShareUnavailable::for($id);
    }
}

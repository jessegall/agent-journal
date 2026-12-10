<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Resolvers\Exceptions\ShareUnavailable;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Support\ShareListSelection;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Share records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Share>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ShareResolver<T> byId(string $id)
 * @method ShareResolver<T> byIds(list<string> $ids)
 * @method ShareResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShareResolver<T> ignoringMissing()
 * @method ShareResolver<T> holdingAuditsPastRetention()
 * @method ShareResolver<T> withMemberOnLink(string $linkId)
 * @method ShareResolver<T> expiryBatch()
 * @method ShareResolver<T> proposedNow()
 * @method ShareResolver<T> newestProposalsBy(ActorReference $requester)
 * @method ShareResolver<T> grantedByOwner(string $userId)
 * @method ShareResolver<T> openedByDigest(string $digest)
 * @method ShareResolver<T> listPage(ShareListSelection $filters)
 * @method ShareResolver<T> numberedInJournal(int $number)
 * @method ShareResolver<T> withReference(string|int $reference)
 * @method ShareResolver<T> oldestFirst()
 * @method ShareResolver<T> newestFirst()
 * @method ShareResolver<T> acrossProjects()
 * @method ShareResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShareResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShareResolver<T> updatedSince(CarbonImmutable $moment)
 * @method ShareResolver<T> ofProject(string $projectId)
 * @method ShareResolver<T> ofNumberGroup(string $numberGroupId)
 * @method ShareResolver<T> ofShareGatewayConfiguration(string $shareGatewayConfigurationId)
 *
 * @deprecated
 */
class ShareResolver extends ModelResolver
{
    /**
     * @return class-string<Share>
     */
    public static function modelClass(): string
    {
        return Share::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ShareResolver<Share>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShareResolver<Option<Share>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareResolver<Collection<int, Share>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShareResolver<LengthAwarePaginator<int, Share>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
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
        return $query->acrossProjects()->liveNow()->count();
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
     * The refusal of an id no Share has.
     */
    protected static function missing(string $id): Exception
    {
        return ShareUnavailable::for($id);
    }
}

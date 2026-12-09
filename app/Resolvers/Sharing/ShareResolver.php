<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Exceptions\ShareUnavailable;
use App\Resolvers\Sharing\Concerns\ShareResolverIdeSupport;
use App\Resolvers\Sharing\Scopes\ShareResolverScopes;
use App\Sharing\Exceptions\ShareProposalUnavailable;
use App\Sharing\Models\Share;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;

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
    use ShareResolverIdeSupport;
    use ShareResolverScopes;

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

    protected static function missing(string $id): Exception
    {
        return ShareUnavailable::for($id);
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
}

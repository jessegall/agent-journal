<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Records\Models\Link;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sharing\Generated\ShareMemberResolverMakers;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareMember;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShareMember records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ShareMemberResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ShareMember>
 *
 * @method static ShareMemberResolver<ShareMember> & RecordResolver<ShareMember> oneById(string $id)
 * @method static ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember> optionalById(string $id)
 * @method static ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember> manyById(string ...$ids)
 * @method static ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ShareMember, ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>, ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>, ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>, ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>> currentFor(Share $share)
 * @method static ShareMemberResolver<list<string>> approvedLinkIdsFor(Share $share)
 * @method static ShareMemberResolver<bool> isApprovedInLiveShare(RecordIdentity $record)
 * @method static ShareMemberResolver<bool> isApprovedOverLiveLink(Share $share, RecordIdentity $source, RecordIdentity $target)
 * @method static ShareMemberResolver<array<string, list<RecordIdentity>>> approvedTargetsFrom(Share $share, RecordIdentity $source)
 */
class ShareMemberResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ShareMemberResolverMakers<T>
     */
    use ShareMemberResolverMakers;

    /**
     * The members the share's current scope still approves.
     *
     * @return ScopedRecordSelection<ShareMember, ShareMemberResolver<ShareMember> & RecordResolver<ShareMember>, ShareMemberResolver<Option<ShareMember>> & OptionResolver<ShareMember>, ShareMemberResolver<Collection<int, ShareMember>> & CollectionResolver<ShareMember>, ShareMemberResolver<LengthAwarePaginator<int, ShareMember>> & PaginatorResolver<ShareMember>>
     */
    protected static function scopeCurrentFor(Share $share): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofScope($share)->stillApproved()->oldestFirst());
    }

    /**
     * The links the share's current scope still approves.
     *
     * @return ShareMemberResolver<list<string>>
     */
    protected static function scopeApprovedLinkIdsFor(Share $share): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readApprovedLinkIdsFor($query, $share));
    }

    /**
     * @param  JournalBuilder<ShareMember>  $query
     * @return list<string>
     */
    private static function readApprovedLinkIdsFor(JournalBuilder $query, Share $share): array
    {
        $linkIds = $query->ofScope($share)->stillApproved()->pluck('link_id')->all();

        $approvedIds = array_map(strval(...), $linkIds);

        return array_values($approvedIds);
    }

    /**
     * Whether a live, unexpired share approves the record in its current scope.
     *
     * @return ShareMemberResolver<bool>
     */
    protected static function scopeIsApprovedInLiveShare(RecordIdentity $record): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsApprovedInLiveShare($query, $record));
    }

    /**
     * @param  JournalBuilder<ShareMember>  $query
     */
    private static function readIsApprovedInLiveShare(JournalBuilder $query, RecordIdentity $record): bool
    {
        $members = $query->targeting($record)->stillApproved()->limit(Share::LIVE_LIMIT)->get(
            ['share_id', 'scope_version'],
        );

        $shareIds = $members->pluck('share_id')->all();
        $unique = array_unique($shareIds);
        $ids = array_values($unique);
        $scopeOfShare = ShareResolver::liveScopeVersions($ids)->resolve();

        return $members->contains(
            fn (ShareMember $member) => ($scopeOfShare[$member->share_id] ?? null) === $member->scope_version,
        );
    }

    /**
     * Whether the share's current scope approves the target linked from the source, over a link that still exists.
     *
     * @return ShareMemberResolver<bool>
     */
    protected static function scopeIsApprovedOverLiveLink(Share $share, RecordIdentity $source, RecordIdentity $target): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readIsApprovedOverLiveLink($query, $share, $source, $target),
        );
    }

    /**
     * @param  JournalBuilder<ShareMember>  $query
     */
    private static function readIsApprovedOverLiveLink(
        JournalBuilder $query,
        Share $share,
        RecordIdentity $source,
        RecordIdentity $target,
    ): bool {
        $linkIds = $query->ofScope($share)
            ->stillApproved()
            ->fromSource($source)
            ->targeting($target)
            ->limit(1)
            ->pluck('link_id')
            ->all();

        return $linkIds !== [] && Link::query()->whereKey($linkIds)->exists();
    }

    /**
     * The targets the share's current scope approves from the source, grouped by their link alias.
     *
     * @return ShareMemberResolver<array<string, list<RecordIdentity>>>
     */
    protected static function scopeApprovedTargetsFrom(Share $share, RecordIdentity $source): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readApprovedTargetsFrom($query, $share, $source));
    }

    /**
     * @param  JournalBuilder<ShareMember>  $query
     * @return array<string, list<RecordIdentity>>
     */
    private static function readApprovedTargetsFrom(JournalBuilder $query, Share $share, RecordIdentity $source): array
    {
        $grouped = [];

        $members = $query
            ->ofScope($share)
            ->stillApproved()
            ->fromSource($source)
            ->get(['target_type', 'target_id']);

        foreach ($members as $member) {
            $grouped[$member->target_type][] = $member->target;
        }

        return $grouped;
    }
}

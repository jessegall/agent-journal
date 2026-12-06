<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Skills\Generated\SkillReadEntryResolverMakers;
use App\Skills\Models\SkillReadEntry;
use App\Support\Data\RecordIdentity;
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
 * The SkillReadEntry records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<SkillReadEntry>
 *
 * @method static SkillReadEntryResolver<SkillReadEntry> & RecordResolver<SkillReadEntry> oneById(string $id)
 * @method static SkillReadEntryResolver<Option<SkillReadEntry>> & OptionResolver<SkillReadEntry> optionalById(string $id)
 * @method static SkillReadEntryResolver<Collection<int, SkillReadEntry>> & CollectionResolver<SkillReadEntry> manyById(string ...$ids)
 * @method static SkillReadEntryResolver<LengthAwarePaginator<int, SkillReadEntry>> & PaginatorResolver<SkillReadEntry> pageById(RecordPage $page, string ...$ids)
 * @method static SkillReadEntryResolver<bool> isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient)
 */
class SkillReadEntryResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SkillReadEntryResolverMakers<T>
     */
    use SkillReadEntryResolverMakers;

    /**
     * Whether this read, still kept, is the recipient's own: only the agent that read a skill is shown it, so no other
     * actor's id matches its agent.
     *
     * @return SkillReadEntryResolver<bool>
     */
    protected static function scopeIsOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsOwnedByRecipient($query, $entry, $recipient));
    }

    /**
     * @param  JournalBuilder<SkillReadEntry>  $query
     */
    private static function readIsOwnedByRecipient(
        JournalBuilder $query,
        RecordIdentity $entry,
        ActorReference $recipient,
    ): bool {
        if ($entry->type !== SkillReadEntry::linkType()) {
            return false;
        }

        return $query->whereKey($entry->id)->ofAgent($recipient->actorId())->exists();
    }
}

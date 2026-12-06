<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Skills\Models\SkillReadEntry;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The SkillReadEntry records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillReadEntry>
 *
 * @method SkillReadEntryResolver one(string $id)
 * @method SkillReadEntryResolver option(string $id)
 * @method SkillReadEntryResolver collection(string ...$ids)
 * @method SkillReadEntryResolver paginator(RecordPage $page, string ...$ids)
 * @method SkillReadEntryResolver isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient)
 */
class SkillReadEntryResolver extends ModelResolver
{
    /**
     * @return class-string<SkillReadEntry>
     */
    public static function modelClass(): string
    {
        return SkillReadEntry::class;
    }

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

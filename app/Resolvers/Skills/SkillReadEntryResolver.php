<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Skills\Generated\SkillReadEntryResolverMakers;
use App\Skills\Models\SkillReadEntry;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The SkillReadEntry records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SkillReadEntry>
 */
class SkillReadEntryResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsOwnedByRecipient($query, $entry, $recipient));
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

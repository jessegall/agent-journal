<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptEditorBinding records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditorBinding>
 *
 * @method ScriptEditorBindingResolver<ScriptEditorBinding> one(string $id)
 * @method ScriptEditorBindingResolver<Option<ScriptEditorBinding>> option(string $id)
 * @method ScriptEditorBindingResolver collection(string ...$ids)
 * @method ScriptEditorBindingResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection currentFor(ProfileKey $profile, string $owner)
 * @method ScopedRecordSelection currentForAgent(string $agent)
 * @method ScopedRecordSelection forInbox(string $inbox)
 * @method ScriptEditorBindingResolver<bool> isEditorInbox(string $inbox)
 * @method ScriptEditorBindingResolver<bool> hasCurrentInbox(string $position, string $owner, string $inbox)
 * @method ScriptEditorBindingResolver<Builder<ScriptEditorBinding>> inboxIds()
 *
 * @phpstan-method ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> collection(string ...$ids)
 * @phpstan-method ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> paginator(RecordPage $page, string ...$ids)
 */
class ScriptEditorBindingResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptEditorBinding>
     */
    public static function modelClass(): string
    {
        return ScriptEditorBinding::class;
    }

    protected static function missingInScope(): Exception
    {
        return ProfileDraftRefused::scriptEditorNotBound();
    }

    /**
     * The ScriptEditorBinding records named currentFor.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    protected static function scopeCurrentFor(ProfileKey $profile, string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofOwner($owner));
    }

    /**
     * The ScriptEditorBinding records named currentForAgent.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    protected static function scopeCurrentForAgent(string $agent): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofAgent($agent));
    }

    /**
     * The ScriptEditorBinding records named forInbox.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    protected static function scopeForInbox(string $inbox): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forInbox($inbox));
    }

    /**
     * Whether the inbox belongs to a script editor.
     *
     * @return ScriptEditorBindingResolver<bool>
     */
    protected static function scopeIsEditorInbox(string $inbox): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsEditorInbox($query, $inbox));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     */
    private static function readIsEditorInbox(JournalBuilder $query, string $inbox): bool
    {
        return $query->forInbox($inbox)->exists();
    }

    /**
     * Whether the owner's current binding at this position uses the inbox.
     *
     * @return ScriptEditorBindingResolver<bool>
     */
    protected static function scopeHasCurrentInbox(string $position, string $owner, string $inbox): self
    {
        return self::reading(
            static fn (JournalBuilder $query) => self::readHasCurrentInbox($query, $position, $owner, $inbox),
        );
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     */
    private static function readHasCurrentInbox(
        JournalBuilder $query,
        string $position,
        string $owner,
        string $inbox,
    ): bool {
        return $query->whereKey($position)->current()->ofOwner($owner)->forInbox($inbox)->exists();
    }

    /**
     * The inboxes of every script editor binding, as a query to filter by.
     *
     * @return ScriptEditorBindingResolver<Builder<ScriptEditorBinding>>
     */
    protected static function scopeInboxIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readInboxIds($query));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     * @return Builder<ScriptEditorBinding>
     */
    private static function readInboxIds(JournalBuilder $query): Builder
    {
        return $query->select('chat_id');
    }
}

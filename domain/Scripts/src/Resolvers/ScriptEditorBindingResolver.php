<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Scripts\Exceptions\ScriptEditorRefused;
use Domain\Scripts\Models\ScriptEditorBinding;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptEditorBinding records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptEditorBinding>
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

    /**
     * The ScriptEditorBinding of the id; a missing one is refused by name.
     *
     * @return ScriptEditorBindingResolver<ScriptEditorBinding>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::inScope(static fn (JournalBuilder $query) => $query->acrossActors()->whereKey($id)));
    }

    /**
     * The ScriptEditorBinding of the id, or none.
     *
     * @return ScriptEditorBindingResolver<Option<ScriptEditorBinding>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ScriptEditorBinding of the ids, in key order; a missing one is refused by name.
     *
     * @return ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    protected static function missingInScope(): Exception
    {
        return ScriptEditorRefused::notBound();
    }

    /**
     * The ScriptEditorBinding records named currentFor.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    public static function currentFor(string $sourceKey, string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forSource($sourceKey)->ofOwner($owner));
    }

    /**
     * The ScriptEditorBinding records named currentForAgent.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    public static function currentForAgent(string $agent): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofAgent($agent));
    }

    /**
     * The ScriptEditorBinding records named forInbox.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding>
     */
    public static function forInbox(string $inbox): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forInbox($inbox));
    }

    /**
     * Whether the inbox belongs to a script editor.
     *
     * @return ScriptEditorBindingResolver<bool>
     */
    public static function isEditorInbox(string $inbox): self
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
    public static function hasCurrentInbox(string $position, string $owner, string $inbox): self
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
    public static function inboxIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readInboxIds($query));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     * @return Builder<ScriptEditorBinding>
     */
    private static function readInboxIds(JournalBuilder $query): Builder
    {
        return $query->acrossActors()->select('chat_id');
    }
}

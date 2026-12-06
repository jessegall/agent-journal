<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Profiles\Generated\ScriptEditorBindingResolverMakers;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnOriginReceiptResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptEditorBinding records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ScriptEditorBinding>
 *
 * @method static ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding> oneById(string $id)
 * @method static ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding> optionalById(string $id)
 * @method static ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding> manyById(string ...$ids)
 * @method static ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> forAgent(ProfileKey $profile, ActorReference $actor)
 * @method static ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> currentFor(ProfileKey $profile, string $owner)
 * @method static ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> currentForAgent(string $agent)
 * @method static ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> forInbox(string $inbox)
 * @method static ScriptEditorBindingResolver<bool> isEditorInbox(string $inbox)
 * @method static ScriptEditorBindingResolver<bool> hasCurrentInbox(string $position, string $owner, string $inbox)
 * @method static ScriptEditorBindingResolver<list<ScriptEditorBinding>> dueBefore(CarbonImmutable $now)
 * @method static ScriptEditorBindingResolver<Builder<ScriptEditorBinding>> inboxIds()
 * @method static ScriptEditorBindingResolver<Builder<ScriptEditorBinding>> agentIds()
 * @method static ScriptEditorBindingResolver<bool> hasSaveMessageReached(ScriptEditorBinding $binding)
 * @method static ScriptEditorBindingResolver<ScriptEditorBinding> boundEditorFor(ProfileKey $profile, ActorReference $actor)
 */
class ScriptEditorBindingResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ScriptEditorBindingResolverMakers<T>
     */
    use ScriptEditorBindingResolverMakers;

    private const int DUE_LIMIT = 40;

    /**
     * The ScriptEditorBinding records named forAgent.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeForAgent(ProfileKey $profile, ActorReference $actor): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofAgent($actor->id))
            ->refusing(ProfileDraftRefused::scriptEditorNotBound());
    }

    /**
     * The ScriptEditorBinding records named currentFor.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeCurrentFor(ProfileKey $profile, string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofOwner($owner));
    }

    /**
     * The ScriptEditorBinding records named currentForAgent.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeCurrentForAgent(string $agent): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofAgent($agent));
    }

    /**
     * The ScriptEditorBinding records named forInbox.
     *
     * @return ScopedRecordSelection<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeForInbox(string $inbox): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofInbox($inbox));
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
        return $query->ofInbox($inbox)->exists();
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
        return $query->whereKey($position)->current()->ofOwner($owner)->ofInbox($inbox)->exists();
    }

    /**
     * The running bindings that are due, oldest first.
     *
     * @return ScriptEditorBindingResolver<list<ScriptEditorBinding>>
     */
    protected static function scopeDueBefore(CarbonImmutable $now): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDueBefore($query, $now));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     * @return list<ScriptEditorBinding>
     */
    private static function readDueBefore(JournalBuilder $query, CarbonImmutable $now): array
    {
        $due = $query->current()->running()->dueAt($now)->oldestDueFirst()->limit(self::DUE_LIMIT)->get();

        return array_values($due->all());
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
        return $query->select('inbox_id');
    }

    /**
     * The agents of every script editor binding, as a query to filter by.
     *
     * @return ScriptEditorBindingResolver<Builder<ScriptEditorBinding>>
     */
    protected static function scopeAgentIds(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAgentIds($query));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     * @return Builder<ScriptEditorBinding>
     */
    private static function readAgentIds(JournalBuilder $query): Builder
    {
        return $query->select('agent_id');
    }

    /**
     * Whether the owner's message that granted the binding's save has reached the editor: its agent runs a turn
     * that accepted its prompt and received that message.
     *
     * @return ScriptEditorBindingResolver<bool>
     */
    protected static function scopeHasSaveMessageReached(ScriptEditorBinding $binding): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasSaveMessageReached($binding));
    }

    private static function readHasSaveMessageReached(ScriptEditorBinding $binding): bool
    {
        $messageId = $binding->save_message_id;
        $session = AgentSessionResolver::liveFor($binding->agent_id)->optional()->resolve();

        if ($messageId === null || $session->isEmpty()) {
            return false;
        }

        $found = SessionTurnResolver::liveFor($session->get()->id)->optional()->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $turn = $found->get();

        if ($turn->prompt_accepted_at === null) {
            return false;
        }

        $actor = ActorReference::forAgent($binding->agent_id);
        $origin = AttentionOrigin::message($messageId)->keyFor($actor);

        return TurnOriginReceiptResolver::matchingKeys($turn, [$origin])->resolve() !== [];
    }

    /**
     * The actor's current binding as the profile's script editor, locked; an actor not bound to it is refused.
     *
     * @return ScriptEditorBindingResolver<ScriptEditorBinding>
     */
    protected static function scopeBoundEditorFor(ProfileKey $profile, ActorReference $actor): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBoundEditorFor($query, $profile, $actor));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     *
     * @throws ProfileDraftRefused
     */
    private static function readBoundEditorFor(
        JournalBuilder $query,
        ProfileKey $profile,
        ActorReference $actor,
    ): ScriptEditorBinding {
        $unbound = ProfileDraftRefused::throwing()->scriptEditorNotBound();

        return $query->locked()->current()->forProfile($profile)->ofAgent($actor->id)->firstOr($unbound);
    }
}

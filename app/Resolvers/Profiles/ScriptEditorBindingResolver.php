<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ScriptEditorBindingResolverMakers;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnOriginReceiptResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<ScriptEditorBinding>
 *
 * @method static ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> forAgent(ProfileKey $profile, ActorReference $actor)
 * @method static ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> currentFor(ProfileKey $profile, string $owner)
 * @method static ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> currentForAgent(string $agent)
 * @method static ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>> forInbox(string $inbox)
 */
class ScriptEditorBindingResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ScriptEditorBindingResolverMakers<T>
     */
    use ScriptEditorBindingResolverMakers;

    private const int DUE_LIMIT = 40;

    /**
     * The ScriptEditorBinding records named forAgent.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeForAgent(ProfileKey $profile, ActorReference $actor): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofAgent($actor->id))
            ->refusing(ProfileDraftRefused::scriptEditorNotBound());
    }

    /**
     * The ScriptEditorBinding records named currentFor.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeCurrentFor(ProfileKey $profile, string $owner): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofOwner($owner));
    }

    /**
     * The ScriptEditorBinding records named currentForAgent.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeCurrentForAgent(string $agent): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofAgent($agent));
    }

    /**
     * The ScriptEditorBinding records named forInbox.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    protected static function scopeForInbox(string $inbox): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofInbox($inbox));
    }

    /**
     * Whether the inbox belongs to a script editor.
     *
     * @return ScriptEditorBindingResolver<bool>
     */
    public static function isEditorInbox(string $inbox): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsEditorInbox($query, $inbox));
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
    public static function hasCurrentInbox(string $position, string $owner, string $inbox): self
    {
        return new self(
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
    public static function dueBefore(CarbonImmutable $now): self
    {
        return new self(static fn (JournalBuilder $query) => self::readDueBefore($query, $now));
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
    public static function inboxIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readInboxIds($query));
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
    public static function agentIds(): self
    {
        return new self(static fn (JournalBuilder $query) => self::readAgentIds($query));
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
    public static function hasSaveMessageReached(ScriptEditorBinding $binding): self
    {
        return new self(static fn (JournalBuilder $query) => self::readHasSaveMessageReached($binding));
    }

    private static function readHasSaveMessageReached(ScriptEditorBinding $binding): bool
    {
        $messageId = $binding->save_message_id;
        $session = AgentSessionResolver::liveOf($binding->agent_id)->optional()->resolve();

        if ($messageId === null || $session->isEmpty()) {
            return false;
        }

        $found = SessionTurnResolver::liveOf($session->get()->id)->optional()->resolve();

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
    public static function boundEditorOf(ProfileKey $profile, ActorReference $actor): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBoundEditorOf($query, $profile, $actor));
    }

    /**
     * @param  JournalBuilder<ScriptEditorBinding>  $query
     *
     * @throws ProfileDraftRefused
     */
    private static function readBoundEditorOf(
        JournalBuilder $query,
        ProfileKey $profile,
        ActorReference $actor,
    ): ScriptEditorBinding {
        $unbound = ProfileDraftRefused::throwing()->scriptEditorNotBound();

        return $query->locked()->current()->forProfile($profile)->ofAgent($actor->id)->firstOr($unbound);
    }
}

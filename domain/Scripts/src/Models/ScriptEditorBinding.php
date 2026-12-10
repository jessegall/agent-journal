<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Models\Agent;
use App\Agents\Support\EditorInbox;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Models\SessionTurn;
use Carbon\CarbonImmutable;
use Domain\Scripts\Events\ScriptEditorBindingChanged;
use Domain\Scripts\Events\ScriptEditorRemoved;
use Domain\Scripts\Exceptions\ScriptEditorRefused;
use Domain\Scripts\Resources\ScriptEditorBindingResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $source_key
 * @property string $owner_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $chat_id
 * @property int $generation
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $stopped_at
 * @property CarbonImmutable|null $removed_at
 * @property int|null $save_version
 * @property string|null $save_message_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Agent $agent
 * @property-read Inbox $chat
 * @property-read ScriptEditor $editor
 * @property-read User $owner
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ScriptEditorBinding extends JournalModel implements EditorBinding
{
    use BelongsToOneActor;
    use Linkable;

    private const int IDLE_MINUTES = 30;

    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'due_at' => 'immutable_datetime',
            'stopped_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
            'save_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        ScriptEditor $editor,
        string $sourceKey,
        ActorReference $owner,
        string $inbox,
        CarbonImmutable $now,
    ): self {
        $binding = new self();
        $binding->prepare($sourceKey, $owner, $editor, $inbox, $now);
        $binding->setRelation('editor', $editor);
        $binding->saveChange();

        return $binding;
    }

    private function prepare(
        string $sourceKey,
        ActorReference $owner,
        ScriptEditor $editor,
        string $inbox,
        CarbonImmutable $now,
    ): void {
        $this->source_key = $sourceKey;
        $this->owner_id = $owner->id;
        $this->belongTo(ActorReference::of($editor));
        $this->chat_id = $inbox;
        $this->generation = 1;
        $this->due_at = $now->addMinutes(self::IDLE_MINUTES);
    }

    // ----------[ Mutations ]----------

    /**
     * Restarts the idle deadline when a message is admitted.
     */
    public function admitMessage(CarbonImmutable $now): void
    {
        $this->stopped_at = null;
        $this->advanceDeadline($now);
    }

    /**
     * Grants one save of the draft version named by the owner's message.
     */
    public function allowSave(int $workingVersion, string $messageId): void
    {
        $this->save_version = $workingVersion;
        $this->save_message_id = $messageId;
        $this->saveChange();
    }

    /**
     * Consumes the matching save grant once the owner's message that granted it has reached the editor.
     */
    public function consumeSave(int $workingVersion): void
    {
        $this->assertSavePermission($workingVersion);
        $this->clearSave();
        $this->saveChange();
    }

    /**
     * Marks the editor stopped and clears its save grant.
     */
    public function stop(CarbonImmutable $now): void
    {
        $this->stopped_at = $now;
        $this->clearSave();
        $this->saveChange();
    }

    /**
     * Retires the binding and marks the editor stopped; the editor's agent is retired once that is saved.
     */
    public function remove(CarbonImmutable $now): void
    {
        $this->removed_at = $now;
        $this->stopped_at = $now;
        $this->clearSave();
        $this->saveChange();

        $editor = $this->owningActor();

        $this->raise(new ScriptEditorRemoved($this->id, $editor->id));
    }

    private function saveChange(): void
    {
        $this->saveAndAssert();

        $this->raise(new ScriptEditorBindingChanged($this->id, $this->source_key));
    }

    private function clearSave(): void
    {
        $this->save_version = null;
        $this->save_message_id = null;
    }

    private function advanceDeadline(CarbonImmutable $now): void
    {
        $this->generation++;
        $this->due_at = $now->addMinutes(self::IDLE_MINUTES);
        $this->saveChange();
    }

    // ----------[ Predicates ]----------

    public function isDue(int $generation, CarbonImmutable $now): bool
    {
        return $this->generation === $generation && $this->due_at <= $now
            && $this->stopped_at === null && $this->removed_at === null;
    }

    public function belongsToInbox(string $inbox): bool
    {
        return $this->chat_id === $inbox;
    }

    /**
     * Whether the owner's message that granted the save reached the editor's live turn, once its prompt was accepted.
     */
    public function hasSaveMessageReached(): bool
    {
        $messageId = $this->save_message_id;
        $liveTurn = Option::fromValue($this->agent->liveSession?->liveTurn);
        $turn = $liveTurn->filter(self::hasAcceptedPrompt(...));

        if ($this->hasNoMessageTurn($messageId, $turn)) {
            return false;
        }

        $editor = $this->owningActor();
        $origin = AttentionOrigin::message($messageId)->keyFor($editor);

        return $turn->get()->receivedOrigins([$origin]) !== [];
    }

    public function allowsClosingWordsOf(ActorReference $agent): bool
    {
        return $this->isOwnedBy($agent) && $this->removed_at === null;
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptEditorBindingResource
    {
        return ScriptEditorBindingResource::from($this);
    }

    public function editorInbox(): EditorInbox
    {
        return new EditorInbox(
            $this->chat_id,
            $this->source_key,
            $this->id,
            $this->owningActor()->id,
            $this->stopped_at !== null,
        );
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an actor who does not own the editor, and an editor that was removed.
     *
     * @throws ScriptEditorRefused
     */
    public function assertBoundTo(ActorReference $actor): void
    {
        if ($this->hasNoActiveOwner($actor)) {
            throw ScriptEditorRefused::notBound();
        }
    }

    private function assertSavePermission(int $workingVersion): void
    {
        if ($this->hasNoReachedSave($workingVersion)) {
            throw ScriptEditorRefused::savePermissionExpired();
        }
    }

    // ----------[ Internals ]----------

    private static function hasAcceptedPrompt(SessionTurn $turn): bool
    {
        return $turn->prompt_accepted_at !== null;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestDueFirst(Builder $query): void
    {
        $query->oldest('due_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSource(Builder $query, string $sourceKey): void
    {
        $query->where('source_key', $sourceKey);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOwner(Builder $query, string $owner): void
    {
        $query->acrossActors()->where('owner_id', $owner);
    }

    /**
     * The current binding of this agent to edit this profile's script.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function boundTo(Builder $query, string $sourceKey, string $agent): void
    {
        $query->current()->forSource($sourceKey)->ofAgent($agent);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agent): void
    {
        $query->ownedBy(ActorReference::forAgent($agent));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inbox): void
    {
        $query->acrossActors()->where('chat_id', $inbox);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereNull('stopped_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueAt(Builder $query, CarbonImmutable $now): void
    {
        $query->where('due_at', '<=', $now);
    }

    /**
     * The agent the record belongs to.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'actor_id');
    }

    /**
     * The agent the record belongs to, seen as a script editor.
     *
     * @return BelongsTo<ScriptEditor, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(ScriptEditor::class, 'actor_id');
    }

    /**
     * The chat the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'chat_id');
    }

    /**
     * The owner the record belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @param  \PhpOption\Option<*>  $turn
     *
     * @phpstan-assert-if-false !=null $messageId
     */
    private function hasNoMessageTurn(string|null $messageId, Option $turn): bool
    {
        return $messageId === null || $turn->isEmpty();
    }

    /** @phpstan-assert-if-false =null $this->removed_at */
    private function hasNoActiveOwner(ActorReference $actor): bool
    {
        return $this->removed_at !== null || ! $actor->isSameAs(ActorReference::forUser($this->owner_id));
    }

    /** @phpstan-assert-if-false !=null $this->save_message_id */
    private function hasNoReachedSave(int $workingVersion): bool
    {
        return $this->save_message_id === null || $this->save_version !== $workingVersion || ! $this->hasSaveMessageReached();
    }
}

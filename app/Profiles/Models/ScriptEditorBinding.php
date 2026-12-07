<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Events\ScriptEditorBindingChanged;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ScriptEditorBindingResource;
use App\Sessions\Models\SessionTurn;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PhpOption\Option;

/**
 * @property string $id
 * @property ProfileKey $profile_key
 * @property string $owner_id
 * @property string $agent_id
 * @property string $chat_id
 * @property int $generation
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $stopped_at
 * @property CarbonImmutable|null $removed_at
 * @property int|null $save_version
 * @property string|null $save_message_id
 */
final class ScriptEditorBinding extends JournalModel implements RootModel
{
    use Linkable;

    private const int IDLE_MINUTES = 30;

    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.ProfileKey::class,
            'generation' => 'integer',
            'due_at' => 'immutable_datetime',
            'stopped_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
            'save_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        ProfileKey $profile,
        ActorReference $owner,
        string $agent,
        string $inbox,
        CarbonImmutable $now,
    ): self {
        $binding = new self();
        $binding->profile_key = $profile;
        $binding->owner_id = $owner->id;
        $binding->agent_id = $agent;
        $binding->chat_id = $inbox;
        $binding->generation = 0;
        $binding->advanceDeadline($now);

        return $binding;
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
     * Retires the binding and marks the editor stopped.
     */
    public function remove(CarbonImmutable $now): void
    {
        $this->removed_at = $now;
        $this->stop($now);
    }

    private function saveChange(): void
    {
        $this->saveAndAssert();
        $this->raise(new ScriptEditorBindingChanged($this->id, $this->profile_key));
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

        if ($messageId === null || $turn->isEmpty()) {
            return false;
        }

        $editor = ActorReference::forAgent($this->agent_id);
        $origin = AttentionOrigin::message($messageId)->keyFor($editor);

        return $turn->get()->receivedOrigins([$origin]) !== [];
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptEditorBindingResource
    {
        return ScriptEditorBindingResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an actor who does not own the editor, and an editor that was removed.
     *
     * @throws ProfileDraftRefused
     */
    public function assertBoundTo(ActorReference $actor): void
    {
        if ($this->removed_at !== null || ! $actor->isSameAs(ActorReference::forUser($this->owner_id))) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }
    }

    private function assertSavePermission(int $workingVersion): void
    {
        if ($this->save_message_id === null || $this->save_version !== $workingVersion || ! $this->hasSaveMessageReached()) {
            throw ProfileDraftRefused::savePermissionExpired();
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
    protected function forProfile(Builder $query, ProfileKey $profile): void
    {
        $query->where('profile_key', $profile->key);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOwner(Builder $query, string $owner): void
    {
        $query->where('owner_id', $owner);
    }

    /**
     * The current binding of this agent to edit this profile's script.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function boundTo(Builder $query, ProfileKey $profile, string $agent): void
    {
        $query->current()->forProfile($profile)->ofAgent($agent);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agent): void
    {
        $query->where('agent_id', $agent);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forInbox(Builder $query, string $inbox): void
    {
        $query->where('chat_id', $inbox);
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
        return $this->belongsTo(Agent::class, 'agent_id');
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
}

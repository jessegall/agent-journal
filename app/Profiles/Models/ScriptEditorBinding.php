<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Events\ScriptEditorBindingChanged;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ScriptEditorBindingResource;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property ProfileKey $profile_key
 * @property string $owner_id
 * @property string $agent_id
 * @property string $inbox_id
 * @property int $generation
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $stopped_at
 * @property CarbonImmutable|null $removed_at
 * @property int|null $save_version
 * @property string|null $save_message_id
 */
final class ScriptEditorBinding extends JournalModel
{
    use Linkable;

    private const int IDLE_MINUTES = 30;

    private const int DUE_LIMIT = 40;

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
        $binding->inbox_id = $inbox;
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
     * Consumes the matching save grant after the editor has received the owner's message.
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
        return $this->inbox_id === $inbox;
    }

    // ----------[ Transformers ]----------

    public function asResource(): ScriptEditorBindingResource
    {
        return ScriptEditorBindingResource::from($this);
    }

    // ----------[ Asserts ]----------

    public static function assertAccessTo(ProfileKey $profile, ActorReference $actor): void
    {
        Profile::findLockedByKey($profile);

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($actor)) {
            self::findLockedForAgent($profile, $actor);
        }
    }

    private function assertSavePermission(int $workingVersion): void
    {
        $messageId = $this->save_message_id;

        if ($messageId === null || $this->save_version !== $workingVersion) {
            throw ProfileDraftRefused::savePermissionExpired();
        }

        $session = AgentSession::findLiveOf($this->agent_id);

        if ($session === null) {
            throw ProfileDraftRefused::savePermissionExpired();
        }

        $turn = SessionTurn::findLiveOf($session->id);
        $actor = ActorReference::forAgent($this->agent_id);
        $origin = AttentionOrigin::message($messageId)->keyFor($actor);

        if ($turn === null || $turn->prompt_accepted_at === null) {
            throw ProfileDraftRefused::savePermissionExpired();
        }

        if (TurnOriginReceipt::resolveMatchingKeys($turn, [$origin]) === []) {
            throw ProfileDraftRefused::savePermissionExpired();
        }
    }

    // ----------[ Queries ]----------

    public static function findLockedForAgent(ProfileKey $profile, ActorReference $actor): self
    {
        return self::locked()->current()->forProfile($profile)->ofAgent($actor->id)->firstOr(
            ProfileDraftRefused::throwing()->scriptEditorNotBound(),
        );
    }

    public static function findCurrentFor(ProfileKey $profile, string $owner): self|null
    {
        return self::query()->current()->forProfile($profile)->ofOwner($owner)->first();
    }

    public static function findCurrentForAgent(string $agent): self|null
    {
        return self::query()->current()->ofAgent($agent)->first();
    }

    public static function findLockedCurrentFor(ProfileKey $profile, string $owner): self|null
    {
        return self::locked()->current()->forProfile($profile)->ofOwner($owner)->first();
    }

    public static function findLockedForInbox(string $inbox): self|null
    {
        return self::locked()->ofInbox($inbox)->first();
    }

    public static function isEditorInbox(string $inbox): bool
    {
        return self::query()->ofInbox($inbox)->exists();
    }

    public static function hasCurrentInbox(string $position, string $owner, string $inbox): bool
    {
        return self::query()->whereKey($position)->current()->ofOwner($owner)->ofInbox($inbox)->exists();
    }

    /**
     * @return list<self>
     */
    public static function findDueBefore(CarbonImmutable $now): array
    {
        $due = self::query()->current()->running()->dueAt($now)->oldestDueFirst()->limit(self::DUE_LIMIT)->get();

        return array_values($due->all());
    }

    /**
     * @return Builder<self>
     */
    public static function findInboxIds(): Builder
    {
        return self::query()->select('inbox_id');
    }

    /**
     * @return Builder<self>
     */
    public static function findAgentIds(): Builder
    {
        return self::query()->select('agent_id');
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
    protected function ofInbox(Builder $query, string $inbox): void
    {
        $query->where('inbox_id', $inbox);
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
}

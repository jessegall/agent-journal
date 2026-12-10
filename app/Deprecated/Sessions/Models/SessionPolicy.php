<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use App\Deprecated\Sessions\Data\StopConditionList;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Exceptions\SessionPolicyFrozen;
use App\Deprecated\Sessions\Resources\SessionPolicyResource;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $session_id
 * @property StartProfileKey|null $profile_key
 * @property int|null $profile_revision
 * @property string|null $configuration_hash
 * @property AccessPolicy $access_policy
 * @property StopConditionList $stop_conditions
 * @property ExecutionPolicy $execution_policy
 * @property string $policy_digest
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $scratch_identity
 * @property int $workspace_generation
 * @property-read AgentSession $agentSession
 * @property-read StartPolicy $policy
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('session_policies')]
final class SessionPolicy extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'access_policy' => AccessPolicy::class,
            'stop_conditions' => StopConditionList::class,
            'execution_policy' => ExecutionPolicy::class,
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $policy) => $policy->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * Stores the start's policy beside the session.
     */
    public static function create(AgentSession $session, StartPolicy $snapshot): self
    {
        $frozen = new self();
        $frozen->prepare($session, $snapshot);
        $frozen->save();

        return $frozen;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SessionPolicyResource
    {
        return SessionPolicyResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<StartPolicy, never>
     */
    protected function policy(): Attribute
    {
        return Accessor::get(fn () => new StartPolicy(
            $this->access_policy,
            $this->stop_conditions,
            $this->execution_policy,
            $this->profile_key,
            $this->profile_revision,
            $this->configuration_hash,
        ));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: a session's policy is fixed when the session starts.
     *
     * @throws SessionPolicyFrozen
     */
    private function assertUnedited(): never
    {
        throw SessionPolicyFrozen::forSession($this->session_id);
    }

    // ----------[ Internals ]----------

    private function prepare(AgentSession $session, StartPolicy $snapshot): void
    {
        $this->session_id = $session->id;
        $this->profile_key = $snapshot->profileKey;
        $this->profile_revision = $snapshot->startRevision;
        $this->configuration_hash = $snapshot->configurationDigest;
        $this->access_policy = $snapshot->access;
        $this->stop_conditions = $snapshot->stopConditions;
        $this->execution_policy = $snapshot->execution;
        $this->policy_digest = $snapshot->digest();
    }
}

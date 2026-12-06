<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Access\Data\AccessPolicy;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Profiles\ProfileKey;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\StopConditions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\SessionPolicyFrozen;
use App\Sessions\Resources\SessionPolicyResource;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $session_id
 * @property ProfileKey|null $profile_key
 * @property int|null $profile_revision
 * @property string|null $configuration_hash
 * @property AccessPolicy $access_policy
 * @property StopConditions $stop_conditions
 * @property ExecutionPolicy $execution_policy
 * @property string $policy_digest
 * @property string|null $scratch_identity
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $policy
 *
 * @mixin \Eloquent
 */
#[Table('session_policies')]
final class SessionPolicy extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.ProfileKey::class,
            'access_policy' => AccessPolicy::class,
            'stop_conditions' => StopConditions::class,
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

    // ----------[ Transformers ]----------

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
        $this->profile_revision = $snapshot->profileRevision;
        $this->configuration_hash = $snapshot->configurationDigest;
        $this->access_policy = $snapshot->access;
        $this->stop_conditions = $snapshot->stopConditions;
        $this->execution_policy = $snapshot->execution;
        $this->policy_digest = $snapshot->digest();
    }

    // ----------[ Queries ]----------

    /**
     * Whether the session's start froze its policy.
     */
    public static function hasPolicyOf(string $sessionId): bool
    {
        return self::query()->ofSession($sessionId)->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * The rows of the given session.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }
}

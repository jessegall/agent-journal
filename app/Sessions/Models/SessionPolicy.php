<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Access\Data\AccessPolicy;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\DelegationPolicy;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Data\ExecutionPolicy;
use App\Sessions\Data\FrozenGrant;
use App\Sessions\Data\FrozenWorkspace;
use App\Sessions\Data\StopConditions;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Exceptions\SessionPolicyFrozen;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use PhpOption\None;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $session_id
 * @property string|null $profile_key
 * @property int|null $profile_revision
 * @property string|null $configuration_hash
 * @property AccessPolicy $access_policy
 * @property StopConditions $stop_conditions
 * @property ExecutionPolicy $execution_policy
 * @property DelegationPolicy|null $delegation_policy
 * @property string $policy_digest
 * @property string|null $scratch_identity
 * @property int $workspace_generation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $policy
 *
 * @mixin \Eloquent
 */
#[Table('session_policies')]
final class SessionPolicy extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_policy' => AccessPolicy::class,
            'stop_conditions' => StopConditions::class,
            'execution_policy' => ExecutionPolicy::class,
            'delegation_policy' => DelegationPolicy::class,
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $policy) => $policy->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * Stores the start's policy and its workspace snapshot.
     *
     * @param  Option<FrozenWorkspace>  $workspace
     * @param  list<FrozenGrant>  $grants  every project the start may reach
     */
    public static function create(
        AgentSession $session,
        Option $workspace,
        StartPolicy $policy,
        int $projectRevision = 0,
        array $grants = [],
    ): self {
        $snapshot = $policy->freezeWorkspace($workspace, $projectRevision, $grants);
        $frozen = new self();
        $frozen->session_id = $session->id;
        $frozen->profile_key = $snapshot->profileKey;
        $frozen->profile_revision = $snapshot->profileRevision;
        $frozen->configuration_hash = $snapshot->configurationDigest;
        $frozen->access_policy = $snapshot->access;
        $frozen->stop_conditions = $snapshot->stopConditions;
        $frozen->execution_policy = $snapshot->execution;
        $frozen->delegation_policy = $snapshot->delegationRights();
        $frozen->policy_digest = $snapshot->digest();
        $frozen->save();

        return $frozen;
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
            $this->delegation_policy,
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

    // ----------[ Queries ]----------

    /**
     * Whether the session's start froze its policy.
     */
    public static function hasPolicyOf(string $sessionId): bool
    {
        return self::query()->ofSession($sessionId)->exists();
    }

    /**
     * The workspace the session's start froze, if it froze one.
     *
     * @return Option<FrozenWorkspace>
     */
    public static function resolveWorkspaceOf(string $sessionId): Option
    {
        $policy = self::query()->ofSession($sessionId)->first();

        if ($policy === null) {
            return None::create();
        }

        return $policy->execution_policy->currentWorkspace();
    }

    /**
     * The access to the project the session's start froze; read only for a session without a frozen policy.
     */
    public static function resolveAccessOf(string $sessionId, string $projectId): ProjectAccess
    {
        $policy = self::query()->ofSession($sessionId)->first();

        if ($policy === null) {
            return ProjectAccess::ReadOnly;
        }

        return $policy->execution_policy->accessOf($projectId);
    }

    /**
     * The workspace generation the session's start froze; 0 for a session without a frozen policy.
     */
    public static function resolveWorkspaceGenerationOf(string $sessionId): int
    {
        return (int) self::query()->ofSession($sessionId)->value('workspace_generation');
    }

    /**
     * The ids of the sessions whose start froze a workspace in the project, among the given sessions.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveSessionIdsInProject(array $ids, string $projectId): array
    {
        $policies = self::query()->ofSessions($ids)->get()->all();

        $inProject = array_filter($policies, static fn (self $policy) => self::isInProject($policy, $projectId));

        return array_values(array_map(fn (self $policy) => $policy->session_id, $inProject));
    }

    /**
     * The policies of the sessions.
     *
     * @param  Builder<self>  $query
     * @param  list<array-key>  $ids
     */
    #[Scope]
    protected function ofSessions(Builder $query, array $ids): void
    {
        $query->whereIn('session_id', $ids);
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

    private static function isInProject(self $policy, string $projectId): bool
    {
        return $policy->execution_policy->currentWorkspace()
            ->map(fn (FrozenWorkspace $workspace) => $workspace->projectId === $projectId)
            ->getOrElse(false);
    }
}

<?php

declare(strict_types=1);

namespace App\Models\Drivers;

use App\Agents\Drivers\Exceptions\ResumeRefused;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Models\Agents\AgentSession;
use App\Models\Sessions\SessionPolicy;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Enums\ResumeRefusal;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $resume_protocol
 * @property string|null $originating_driver_key
 * @property int|null $account_generation
 * @property string|null $workspace_identity
 * @property string $settings_identity
 * @property string $native_id
 * @property string $agent_id
 * @property string|null $context_reference
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class DriverConversation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    // ----------[ Constructors ]----------

    /**
     * The conversation a session first enters, under the host settings it ran with.
     */
    public static function create(
        AgentSession $session,
        string $settingsIdentity,
        string $nativeId,
        string|null $context,
    ): self {
        $driverConversation = new self();
        $driverConversation->resume_protocol = $session->driver_key;
        $driverConversation->settings_identity = $settingsIdentity;
        $driverConversation->native_id = $nativeId;
        $driverConversation->agent_id = $session->agent_id;
        $driverConversation->workspace_identity = SessionPolicy::resolveWorkspaceIdentityOf($session->id);
        $driverConversation->context_reference = $context;
        $driverConversation->save();

        return $driverConversation;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a session of this agent, started for this context, may continue the conversation.
     */
    public function admits(string $agentId, string|null $contextReference, string|null $workspaceIdentity): bool
    {
        return $this->agent_id === $agentId
            && $this->context_reference === $contextReference
            && $this->isInWorkspace($workspaceIdentity);
    }

    public function isInWorkspace(string|null $identity): bool
    {
        return $identity !== null && $this->workspace_identity === $identity;
    }

    // ----------[ Asserts ]----------

    /**
     * @throws ResumeRefused
     */
    public function assertContinuableBy(
        string $agentId,
        string $driver,
        string|null $contextReference,
        string $workspaceIdentity,
    ): void {
        $refusal = match (true) {
            $this->agent_id !== $agentId => ResumeRefusal::OtherAgent,
            $this->resume_protocol !== $driver => ResumeRefusal::OtherDriver,
            $this->context_reference !== $contextReference => ResumeRefusal::OtherContext,
            ! $this->isInWorkspace($workspaceIdentity) => ResumeRefusal::OtherWorkspace,
            default => null,
        };

        if ($refusal !== null) {
            throw ResumeRefused::because($refusal);
        }
    }

    // ----------[ Queries ]----------

    /**
     * The exact conversation row, checked against the agent, driver, context and workspace.
     *
     * @throws ResumeRefused
     */
    public static function findContinuable(
        string $conversationId,
        string $agentId,
        string $driver,
        string|null $contextReference,
        string $workspaceIdentity,
    ): self {
        $conversation = self::query()
            ->whereKey($conversationId)
            ->firstOr(ResumeRefused::throwing()->because(ResumeRefusal::ConversationMissing));

        $conversation->assertContinuableBy($agentId, $driver, $contextReference, $workspaceIdentity);

        return $conversation;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function native(Builder $query, string $driver, string $settingsIdentity, string $nativeId): void
    {
        $query->where('resume_protocol', $driver)->where(
            'settings_identity',
            $settingsIdentity,
        )->where('native_id', $nativeId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $identities
     */
    #[Scope]
    protected function inWorkspaces(Builder $query, array $identities): void
    {
        $query->whereIn('workspace_identity', $identities);
    }

    /**
     * The rows of any of the given agents.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofAgents(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('agent_id', $ids);
    }

    /**
     * The rows of the given context reference.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withContextReference(Builder $query, string|null $reference): void
    {
        $query->where('context_reference', $reference);
    }

    /**
     * The rows of the given resume protocol.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withResumeProtocol(Builder $query, string $protocol): void
    {
        $query->where('resume_protocol', $protocol);
    }

    /**
     * The rows by created at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }
}

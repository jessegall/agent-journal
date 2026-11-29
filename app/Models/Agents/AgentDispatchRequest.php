<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Agents\Enums\DispatchDecision;
use App\Agents\Exceptions\DispatchRefused;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Events\Agents\AgentDispatchDecided;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectMembership;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * A subagent a parent asked for on another project, waiting for the owner: the parent and its session, where the
 * subagent would work and how, its profile, name and work, and a digest over all of it, so the owner approves exactly
 * that request, once, and a changed choice needs a new one.
 *
 * @property string $id
 * @property string $parent_agent_id
 * @property string $parent_session_id
 * @property string $project_id
 * @property ProjectSourceType $source_type
 * @property string $source_id
 * @property WorkspaceMode $workspace_mode
 * @property string $profile_key
 * @property string $name
 * @property string $work
 * @property string $start_request_id
 * @property string $digest
 * @property DispatchDecision|null $decision
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $current_digest
 *
 * @mixin \Eloquent
 */
final class AgentDispatchRequest extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;
    use ProjectMembership;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => ProjectSourceType::class,
            'workspace_mode' => WorkspaceMode::class,
            'decision' => DispatchDecision::class,
            'decided_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The parent's request, waiting for the owner; asked again under the same start id, it is the one made first.
     */
    public static function create(
        Agent $parent,
        string $parentSessionId,
        string $projectId,
        ProjectSourceType $sourceType,
        string $sourceId,
        WorkspaceMode $mode,
        string $profileKey,
        string $name,
        string $work,
        string $startRequestId,
    ): self {
        $existing = self::findForStartRequest($startRequestId);

        if ($existing !== null) {
            return $existing;
        }

        $request = new self();
        $request->parent_agent_id = $parent->id;
        $request->parent_session_id = $parentSessionId;
        $request->project_id = $projectId;
        $request->source_type = $sourceType;
        $request->source_id = $sourceId;
        $request->workspace_mode = $mode;
        $request->profile_key = $profileKey;
        $request->name = $name;
        $request->work = $work;
        $request->start_request_id = $startRequestId;
        $request->digest = $request->current_digest;
        $request->saveAndAssert();

        return $request;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the owner's decision, once, on exactly the request the owner saw.
     *
     * @throws DispatchRefused when it was decided already or the owner saw another request
     */
    public function decide(DispatchDecision $decision, string $seenDigest): void
    {
        $this->assertDecidable($seenDigest);
        $this->decision = $decision;
        $this->decided_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentDispatchDecided($this->id, $decision));
    }

    // ----------[ Accessors ]----------

    /**
     * The digest over every part the owner approves, as the row holds them now.
     *
     * @return Attribute<lowercase-string&non-falsy-string, never>
     */
    protected function currentDigest(): Attribute
    {
        return Accessor::get(fn () => hash('sha256', json_encode([
            $this->parent_agent_id,
            $this->parent_session_id,
            $this->project_id,
            $this->source_type->value,
            $this->source_id,
            $this->workspace_mode->value,
            $this->profile_key,
            $this->name,
            $this->work,
            $this->start_request_id,
        ], JSON_THROW_ON_ERROR)));
    }

    // ----------[ Asserts ]----------

    /**
     * @throws DispatchRefused when it was decided already or the owner saw another request
     */
    private function assertDecidable(string $seenDigest): void
    {
        if ($this->decision !== null) {
            throw DispatchRefused::decidedAlready($this->id);
        }

        if (! hash_equals($this->digest, $seenDigest) || ! hash_equals($this->digest, $this->current_digest)) {
            throw DispatchRefused::changedSinceSeen($this->id);
        }
    }

    // ----------[ Queries ]----------

    /**
     * The request made under the start id; none before it was asked.
     */
    public static function findForStartRequest(string $startRequestId): self|null
    {
        return self::query()->forStartRequest($startRequestId)->first();
    }

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forStartRequest(Builder $query, string $startRequestId): void
    {
        $query->where('start_request_id', $startRequestId);
    }
}

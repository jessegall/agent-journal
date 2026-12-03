<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Events\SessionTokenIssued;
use App\Sessions\Events\SessionTokenRevoked;
use App\Sessions\Events\SessionTokenRotated;
use App\Sessions\Resources\SessionTokenResource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $agent_session_id
 * @property string $token_hash
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AgentSession|null $session
 *
 * @mixin \Eloquent
 */
final class SessionToken extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * The token is issued for the session given, kept only as its hash.
     */
    public function issueFor(AgentSession $session, string $digest): void
    {
        $this->agent_session_id = $session->id;
        $this->token_hash = $digest;
        $this->saveAndAssert();
        $this->raise(new SessionTokenIssued($this->id, $session->id));
    }

    /**
     * Replaces the token: the old one stops working at once, and the session keeps its one credential row.
     */
    public function rotateTo(string $digest): void
    {
        $this->token_hash = $digest;
        $this->revoked_at = null;
        $this->saveAndAssert();
        $this->raise(new SessionTokenRotated($this->id));
    }

    /**
     * The token is revoked at the time given; it is refused from then on.
     */
    public function revokeAt(CarbonImmutable $time): void
    {
        $this->revoked_at = $time;
        $this->saveAndAssert();
        $this->raise(new SessionTokenRevoked($this->id));
    }

    // ----------[ Predicates ]----------

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SessionTokenResource
    {
        return SessionTokenResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'agent_session_id');
    }
}

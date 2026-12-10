<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Events\SessionTokenIssued;
use App\Deprecated\Sessions\Events\SessionTokenRevoked;
use App\Deprecated\Sessions\Events\SessionTokenRotated;
use App\Deprecated\Sessions\Resources\SessionTokenResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SensitiveParameter;

/**
 * @property string $id
 * @property string $agent_session_id
 * @property string $token_hash
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SessionToken extends JournalModel
{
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
     * The session's token, kept only as its digest.
     */
    public static function issue(AgentSession $session, string $digest): self
    {
        $token = new self();
        $token->agent_session_id = $session->id;
        $token->token_hash = $digest;
        $token->saveAndAssert();
        $token->raise(new SessionTokenIssued($token->id, $session->id));

        return $token;
    }

    /**
     * The digest a token is kept and looked up by.
     */
    public static function digestOf(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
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

    // ----------[ Getters ]----------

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

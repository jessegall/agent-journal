<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Agents\Models\AgentSession;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * One immutable request to run a turn of a session: its id, the session and generations it was decided for, the
 * prompt, and the exact origins it answers. The worker that runs it is handed this, never a fresh lookup by agent.
 *
 * @deprecated
 */
final class TurnRequest extends Data
{
    /**
     * @param  list<string>  $originKeys
     */
    public function __construct(
        public readonly string $id,
        public readonly string $agentId,
        public readonly string $sessionId,
        public readonly string $prompt,
        public readonly array $originKeys,
        public readonly string|null $replyInboxId = null,
    ) {}

    /**
     * A new request to run a turn of the session with the prompt, answering the origins, and replying in the inbox
     * when the origins name one.
     *
     * @param  list<string>  $originKeys
     */
    public static function forSession(
        AgentSession $session,
        string $prompt,
        array $originKeys,
        string|null $replyInboxId = null,
    ): self {
        $sessionResource = $session->asResource();

        $requestId = strtolower((string) Str::ulid());

        return new self(
            $requestId,
            $sessionResource->agentId,
            $sessionResource->id,
            $prompt,
            $originKeys,
            $replyInboxId,
        );
    }

    /**
     * The same request, moved to the agent's new session when the session it named was ended and started again.
     */
    public function inSession(AgentSession $session): self
    {
        return clone ($this, ['sessionId' => $session->id]);
    }

    /**
     * The container name the turn's attempt runs under, the same for every try of this request.
     */
    public function containerName(): string
    {
        return "journal-agent-{$this->agentId}-{$this->id}";
    }
}

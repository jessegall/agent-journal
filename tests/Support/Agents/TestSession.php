<?php

declare(strict_types=1);

namespace Tests\Support\Agents;

use App\Agents\Commands\RecordHeartbeat\RecordHeartbeatCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Models\AgentSession;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\ToolOutcome;
use App\Drivers\Hooks\FinishedToolCalls;
use App\Drivers\Inputs\Data\SessionStartDetails;
use App\Drivers\Inputs\Dtos\CompactionDetails;
use App\Sessions\SessionTokenService;
use App\States\Data\StackTarget;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Data\ToolResult;
use App\Support\Inputs\Dtos\HookIdentity;
use Carbon\CarbonImmutable;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent's session, acted on in its own scope: it heartbeats, falls silent, exits, loses its credential, starts its
 * context again, finishes tool calls and is handed its skills, each in the agent's own request.
 */
final class TestSession
{
    /**
     * @var list<string> the context lines the last context start was answered with
     */
    private array $context = [];

    public function __construct(private readonly TestJournal $journal, private readonly AgentSession $session) {}

    /**
     * The session's agent sends a heartbeat, as a running agent does.
     */
    public function sendHeartbeat(): self
    {
        $this->journal->actAsAgentIds($this->session->agent_id, $this->session->id);

        try {
            $this->journal->run(new RecordHeartbeatCommand($this->session->id));
        } finally {
            $this->journal->reselect();
        }

        return $this;
    }

    /**
     * The owner stops the agent, as the chat's Stop does: its session ends and its token is revoked.
     */
    public function stop(): self
    {
        $this->journal->asOwner(new StopAgentCommand($this->session->agent_id));

        return $this;
    }

    /**
     * The session's credential is revoked.
     */
    public function revokeToken(): self
    {
        $this->journal->service(SessionTokenService::class)->revoke($this->session);

        return $this;
    }

    /**
     * The session ends now, its credential left live.
     */
    public function end(): self
    {
        $this->session->endAt(CarbonImmutable::now());

        return $this;
    }

    /**
     * The session's context starts again in the agent's own hook request, as its driver's start, clear, resume or
     * compaction hook does; the context lines the stack answered it with are kept.
     */
    public function startContext(ContextStartType $type): self
    {
        $this->journal->actAsAgentIds($this->session->agent_id, $this->session->id);
        $identity = new HookIdentity(
            $this->session->agent_id,
            $this->session->id,
            'hook-'.bin2hex(random_bytes(4)),
            hash('sha256', $type->value),
        );
        $input = $type === ContextStartType::Compact
            ? new ContextCompacted($identity, new CompactionDetails('compaction-'.bin2hex(random_bytes(4))))
            : new SessionStarted($identity, new SessionStartDetails('vendor-session', $type, null));
        $target = new StackTarget($this->session->agent_id, $this->session->id);
        $this->context = $this->journal->replyHook($target, $input, TestJournal::testDriver())->context;

        return $this;
    }

    /**
     * The session's tool call finished with this outcome, announced as the hook route does after its replay check, so
     * every listener of a finished tool call receives it in the agent's own request.
     *
     * @param  array<string, mixed>  $arguments
     */
    public function finishToolCall(string $tool, array $arguments, ToolOutcome $outcome = ToolOutcome::Succeeded): self
    {
        $this->journal->actAsAgentIds($this->session->agent_id, $this->session->id);
        $input = new ToolFinished(
            new HookIdentity(
                $this->session->agent_id,
                $this->session->id,
                'hook-'.bin2hex(random_bytes(4)),
                hash('sha256', $tool),
            ),
            new ToolResult($tool, $outcome, new DriverToolInput($arguments)),
        );
        $this->journal->service(FinishedToolCalls::class)->announce(
            new StackTarget($this->session->agent_id, $this->session->id),
            $input,
        );

        return $this;
    }

    /**
     * The context lines the stack gave at the last context start, in order.
     *
     * @return list<string>
     */
    public function context(): array
    {
        return $this->context;
    }
}

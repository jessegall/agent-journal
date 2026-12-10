<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Agents;

use App\Agents\Commands\RecordHeartbeat\RecordHeartbeatCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Models\AgentSession;
use App\Drivers\Events\ToolCallFinished;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\ToolOutcome;
use App\Drivers\Inputs\Data\SessionStartDetail;
use App\Drivers\Inputs\Dtos\CompactionDetail;
use App\States\Data\StackTarget;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Data\HookIdentity;
use App\Support\Inputs\Data\ToolResult;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
     * Stopping the agent ends its session and revokes its token.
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
        $this->session->refresh()->sessionToken?->revokeAt(CarbonImmutable::now());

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
        $hookId = 'hook-'.bin2hex(random_bytes(4));
        $inputDigest = hash('sha256', $type->value);
        $identity = new HookIdentity(
            $this->session->agent_id,
            $this->session->id,
            $hookId,
            $inputDigest,
        );
        $input = $type === ContextStartType::Compact
            ? new ContextCompacted($identity, new CompactionDetail('compaction-'.bin2hex(random_bytes(4))))
            : new SessionStarted($identity, new SessionStartDetail('vendor-session', $type));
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
        $hookId = 'hook-'.bin2hex(random_bytes(4));
        $inputDigest = hash('sha256', $tool);
        $input = new ToolFinished(
            new HookIdentity(
                $this->session->agent_id,
                $this->session->id,
                $hookId,
                $inputDigest,
            ),
            new ToolResult($tool, $outcome, new DriverToolInput($arguments)),
        );
        $target = new StackTarget($this->session->agent_id, $this->session->id);
        $this->journal->service(Dispatcher::class)->dispatch(new ToolCallFinished($target, $input->finishedTool));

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

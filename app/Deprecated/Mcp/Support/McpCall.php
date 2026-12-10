<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Agents\AgentContext;
use App\Agents\Commands\RecordToolCall\RecordToolCallCommand;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Models\AgentToolCall;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Refusals\RefusalMapper;
use App\Deprecated\Mcp\Contracts\McpCall as McpCallContract;
use App\Deprecated\Mcp\Data\ToolResult;
use Closure;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Psr\Log\LoggerInterface;
use Throwable;
use App\Deprecated\Mcp\Support\ResultBudget;
use App\Deprecated\Mcp\Support\Refusal;
use App\Deprecated\Mcp\Support\McpReply;

/**
 * One MCP call of the signed agent: it runs the tool's or resource's answer, turns a failure into a refusal and logs
 * one line with who called, how long it took and its outcome, never the arguments or the body; a failure also names
 * its class and message and carries itself as the cause. A tool call is also kept, whole, in the agent's tool call log.
 *
 * @deprecated
 */
#[DispatchesCommand(RecordToolCallCommand::class)]
final readonly class McpCall implements McpCallContract
{
    public function __construct(
        private AgentContext $agent,
        private RefusalMapper $refusals,
        private ResultBudget $budget,
        private LoggerInterface $logger,
        private CommandBus $commands,
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @param  Closure(): ToolResult  $reply
     */
    public function replyTool(string $tool, array $arguments, Closure $reply): ResponseFactory
    {
        $replied = $this->reply(
            'tool',
            $tool,
            fn () => $this->budget->fit($reply()),
            fn (Refusal $refusal) => $refusal->toolResponse(),
        );

        $argumentText = json_encode(
            (object) $arguments,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        $replyPieces = $replied->response->responses()->map(fn (Response $piece) => (string) $piece->content());
        $replyText = $replyPieces->implode("\n");

        $call = new RecordedToolCall($tool, $argumentText, $replyText, $replied->outcome, $replied->milliseconds);
        $this->commands->run(new RecordToolCallCommand($this->agent->agentId, $call));

        return $replied->response;
    }

    /**
     * @param  Closure(): Response  $content
     */
    public function replyResource(string $uri, Closure $content): Response
    {
        return $this->reply(
            'resource',
            $uri,
            $content,
            fn (Refusal $refusal) => $refusal->resourceResponse(),
        )->response;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $reply
     * @param  Closure(Refusal): T  $refused
     * @return McpReply<T>
     */
    private function reply(string $type, string $subject, Closure $reply, Closure $refused): McpReply
    {
        $started = hrtime(true);
        $cause = [];

        try {
            $response = $reply();
            $outcome = AgentToolCall::OUTCOME_SUCCEEDED;
        } catch (Throwable $failure) {
            $refusal = Refusal::of($this->refusals->refusal($failure, $subject, $this->agent->call->callId));
            $response = $refused($refusal);
            $outcome = $refusal->code->value;

            $cause = [
                'failure' => $failure::class,
                'message' => $failure->getMessage(),
                'exception' => $failure,
            ];
        }

        $milliseconds = intdiv(hrtime(true) - $started, 1_000_000);

        $this->logger->info("mcp.{$type}", [
            $type => $subject,
            'agent_id' => $this->agent->agentId,
            'session_id' => $this->agent->sessionId,
            'correlation_id' => $this->agent->call->callId,
            'duration_ms' => $milliseconds,
            'outcome' => $outcome,
            ...$cause,
        ]);

        return new McpReply($response, $outcome, $milliseconds);
    }
}

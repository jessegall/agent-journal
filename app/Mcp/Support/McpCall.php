<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Agents\AgentToolCallLogService;
use App\Agents\Data\RecordedToolCall;
use App\Agents\Models\AgentToolCall;
use App\Bus\Contracts\Refusals\RefusalMapper;
use App\Mcp\Contracts\McpCall as McpCallContract;
use App\Mcp\Data\ToolResult;
use App\Support\ActorReference;
use App\Support\AgentContext;
use Closure;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * One MCP call of the signed agent: it runs the tool's or resource's answer, turns a failure into a refusal and logs
 * one line with who called, how long it took and its outcome, never the arguments or the body; a failure also names
 * its class and message and carries itself as the cause. A tool call is also kept, whole, in the agent's tool call log.
 */
final readonly class McpCall implements McpCallContract
{
    public function __construct(
        private AgentContext $agent,
        private RefusalMapper $refusals,
        private ResultBudget $budget,
        private LoggerInterface $logger,
        private AgentToolCallLogService $toolCalls,
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @param  Closure(): ToolResult  $answer
     */
    public function answerTool(string $tool, array $arguments, Closure $answer): ResponseFactory
    {
        $answered = $this->answer(
            'tool',
            $tool,
            fn () => $this->budget->fit($answer()),
            fn (Refusal $refusal) => $refusal->toolResponse(),
        );

        $agent = ActorReference::forAgent($this->agent->agentId);

        $argumentText = json_encode(
            (object) $arguments,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
        $answerParts = $answered->response->responses()->map(fn (Response $part) => (string) $part->content());
        $answerText = $answerParts->implode("\n");

        $this->toolCalls->record($agent, new RecordedToolCall(
            $tool,
            $argumentText,
            $answerText,
            $answered->outcome,
            $answered->milliseconds,
        ));

        return $answered->response;
    }

    /**
     * @param  Closure(): Response  $content
     */
    public function answerResource(string $uri, Closure $content): Response
    {
        return $this->answer(
            'resource',
            $uri,
            $content,
            fn (Refusal $refusal) => $refusal->resourceResponse(),
        )->response;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $answer
     * @param  Closure(Refusal): T  $refused
     * @return McpAnswer<T>
     */
    private function answer(string $type, string $subject, Closure $answer, Closure $refused): McpAnswer
    {
        $started = hrtime(true);
        $cause = [];

        try {
            $response = $answer();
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

        return new McpAnswer($response, $outcome, $milliseconds);
    }
}

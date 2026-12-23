<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Str;

/**
 * Runs a shell command as an agent's driver does, and moves it to the background as the hook of the driver says.
 */
trait MovesCommandsToBackground
{
    /**
     * The driver's id of the tool call of the moved command.
     */
    private const string MOVED_CALL = 'moved-call';

    /**
     * Records the run's shell command and its move to the background, and gives its process.
     *
     * @param  string  $runId
     * @param  string  $command
     * @param  string  $driverCallId
     * @param  Option<string>  $purpose  what the agent said the command does
     * @return Process
     */
    protected function moveCommandToBackground(
        string $runId,
        string $command = 'npm test',
        string $driverCallId = self::MOVED_CALL,
        Option $purpose = new None(),
    ): Process {
        $input = $purpose->map(static fn (string $words): array => ['description' => $words])->getOrElse([]);
        $payload = ['tool_use_id' => $driverCallId, 'tool_input' => $input];
        $response = 'Command did not complete in time and was moved to the background (ID: b1).';
        $moved = [...$payload, 'tool_response' => $response];
        $requestId = $this->recordShellHook($runId, 'PreToolUse', $payload, $command);

        $this->recordShellHook($runId, 'PostToolUse', $moved, $command);

        return Process::query()->withToolCall($runId, $requestId)->firstOrFail();
    }

    /**
     * Records the notice of the driver to the agent that the moved command ended with the code and the status.
     */
    protected function notifyMovedCommandEnded(string $runId, int $exitCode, string $status = 'completed'): void
    {
        $notice = '<task-notification><tool-use-id>'.self::MOVED_CALL.'</tool-use-id>'
            ."<status>{$status}</status><summary>Background command ended (exit code {$exitCode})</summary></task-notification>";
        $prompt = new HookProtocol()->callOf(['hook_event_name' => 'UserPromptSubmit', 'prompt' => $notice]);

        $this->dispatch(new RecordHookCallCommand(
            $runId,
            $prompt->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));
    }

    /**
     * Records the shell command a native child of the run requests, and gives the id of the request.
     */
    protected function requestShellOfSubagent(string $runId, string $command = 'node shot.cjs'): string
    {
        return $this->recordShellHook($runId, 'PreToolUse', $this->subagentPayload($command), $command);
    }

    /**
     * Records the end of that command, or its move to the background, as the tool replied.
     */
    protected function finishShellOfSubagent(string $runId, string $reply, string $command = 'node shot.cjs'): void
    {
        $payload = [...$this->subagentPayload($command), 'tool_response' => $reply];

        $this->recordShellHook($runId, 'PostToolUse', $payload, $command);
    }

    /**
     * What the driver sends with a shell command of a native child.
     *
     * @param  string  $command
     * @return array<string, mixed>
     */
    private function subagentPayload(string $command): array
    {
        return [
            'tool_use_id' => 'subagent-'.hash('crc32b', $command),
            'session_id' => 'one',
            'agent_id' => 'a63b',
            'tool_input' => ['command' => $command],
        ];
    }

    /**
     * Records a hook call of the shell tool, and gives the id the journal keeps it under.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  string  $command
     * @return string
     */
    private function recordShellHook(string $runId, string $event, array $payload, string $command): string
    {
        $hookId = (string) Str::ulid();
        $call = new HookProtocol()->callOf([
            ...$payload,
            'hook_event_name' => $event,
            'tool_name' => 'Bash',
            'tool_input' => [...$payload['tool_input'] ?? [], 'command' => $command],
        ]);

        $this->dispatch(new RecordHookCallCommand($runId, $call->withHookId($hookId), HookResponse::neutral()));

        return $hookId;
    }
}

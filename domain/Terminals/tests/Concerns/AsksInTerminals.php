<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Str;

/**
 * Has Claude in a terminal ask its user something with its own tool.
 */
trait AsksInTerminals
{
    use StartsTerminalChats;

    /**
     * The chat of a terminal whose Claude asks which colour it is to be.
     */
    private function askingChat(): TerminalChat
    {
        $run = $this->startedClaudeChat();

        $this->callQuestionHook($run->id, 'PreToolUse');

        return TerminalChat::query()->forRun($run->id)->sole();
    }

    /**
     * Has the hook of the tool that asks which colour it is to be come in from the run.
     */
    private function callQuestionHook(
        string $runId,
        string $event,
        HookResponse|null $response = null,
    ): void {
        $this->callHook($runId, [
            'hook_event_name' => $event,
            'tool_name' => 'AskUserQuestion',
            'tool_use_id' => 'question-1',
            'tool_input' => ['questions' => [['question' => 'Which colour?'], ['question' => 'Which size?']]],
        ], $response);
    }

    /**
     * Has a hook of Claude come in from the run.
     *
     * @param  DriverRunResource  $run
     * @param  array<string, mixed>  $payload
     * @param  HookResponse|null  $response
     */
    private function callHook(string $runId, array $payload, HookResponse|null $response = null): void
    {
        $call = new HookProtocol()->callOf(['session_id' => 'one', ...$payload])->withHookId((string) Str::ulid());

        $this->dispatch(new RecordHookCallCommand($runId, $call, $response ?? HookResponse::neutral()));
    }
}

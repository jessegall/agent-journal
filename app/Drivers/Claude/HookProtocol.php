<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\HookPayload;
use App\Drivers\JsonHookProtocol;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Enums\HookType;

/**
 * Claude's hooks: its shell tool reports what it printed as stdout and stderr.
 */
final readonly class HookProtocol extends JsonHookProtocol
{
    /**
     * Claude's tools by what they do; Bash may read or write.
     */
    protected const array TOOL_TYPES = [
        'Read' => ToolType::Read,
        'Glob' => ToolType::Read,
        'Grep' => ToolType::Read,
        'LS' => ToolType::Read,
        'WebFetch' => ToolType::Read,
        'WebSearch' => ToolType::Read,
        'ToolSearch' => ToolType::Read,
        'Write' => ToolType::Write,
        'Edit' => ToolType::Write,
        'MultiEdit' => ToolType::Write,
        'NotebookEdit' => ToolType::Write,
        'Bash' => ToolType::Shell,
        'Task' => ToolType::Subagent,
        'Agent' => ToolType::Subagent,
    ];

    /**
     * The key of each tool's input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [
        'Bash' => 'command',
        'Read' => 'file_path',
        'Write' => 'file_path',
        'Edit' => 'file_path',
        'MultiEdit' => 'file_path',
        'NotebookEdit' => 'notebook_path',
        'Glob' => 'pattern',
        'Grep' => 'pattern',
        'WebFetch' => 'url',
        'WebSearch' => 'query',
        'Task' => 'description',
        'Agent' => 'description',
    ];

    public const string PROVIDER = 'claude';

    /**
     * The agent image holds the journal's hooks and settings as Claude's managed configuration, so a call reads the
     * project's settings only.
     */
    public const array SETTINGS = [
        '--setting-sources',
        'project',
    ];

    /**
     * Claude reads a tool hook's context lines, and runs a rewritten shell line in place of the one it asked for, only
     * from the hook's own output.
     *
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    protected function passedReplyOf(HookCall $call, HookResponse $response): array
    {
        $isToolRequest = HookType::tryFrom($call->event) === HookType::ToolRequested;
        $hasHookOutput = $response->shellCommand->isDefined() || $response->context !== '';

        $isPassedOn = ! $isToolRequest || ! $hasHookOutput;

        if ($isPassedOn) {
            return parent::passedReplyOf($call, $response);
        }

        $output = [
            'hookEventName' => HookType::ToolRequested->value,
            ...$this->rewriteOf($call, $response),
            'additionalContext' => $response->context,
        ];

        $reply = ['hookSpecificOutput' => array_filter($output, self::isFilled(...))];

        return [
            'stdout' => json_encode($reply, JSON_THROW_ON_ERROR),
            'stderr' => '',
            'exitCode' => 0,
        ];
    }

    /**
     * The part of the reply that has Claude run the rewritten shell line; nothing when the line was not rewritten.
     *
     * @return array<string, mixed>
     */
    private function rewriteOf(HookCall $call, HookResponse $response): array
    {
        if ($response->shellCommand->isEmpty()) {
            return [];
        }

        $input = [
            ...$call->payload['tool_input'],
            'command' => $response->shellCommand->get(),
        ];

        return [
            'permissionDecision' => 'allow',
            'updatedInput' => $input,
        ];
    }

    /**
     * Whether a value of the reply holds something.
     */
    private static function isFilled(mixed $value): bool
    {
        return $value !== '';
    }

    protected function outputOf(HookPayload $hook): string
    {
        return $hook->responseStdout().$hook->responseStderr();
    }

    /**
     * The arguments that set how hard Claude thinks; none when the start leaves it to the program.
     *
     * @return list<string>
     */
    public static function effortArguments(DriverStartOptions $start): array
    {
        return $start->effort->map(static fn (DriverEffort $effort): array => [
            '--effort',
            $effort->key(),
        ])->getOrElse([]);
    }
}

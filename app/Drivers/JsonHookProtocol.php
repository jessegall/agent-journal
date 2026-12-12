<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\States\Enums\HookType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Hooks whose payload is the JSON that Claude and Codex both send: the event, the tool and, for the shell tool, its
 * command. A refused tool call exits with 2 and writes the reason to standard error.
 */
abstract readonly class JsonHookProtocol implements ProviderHookProtocol
{
    private const int REFUSED_EXIT_CODE = 2;

    /**
     * What each of this program's own tools does, by the name the program gives it; any other tool is another kind.
     */
    protected const array TOOL_TYPES = [];

    /**
     * The key of each of this program's tools' input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [];

    /**
     * How every program names a tool of the journal's own MCP server.
     */
    private const string JOURNAL_TOOL_PREFIX = 'mcp__journal__';

    /**
     * The inputs of a journal tool that say what it is about, the first given wins: a record's title, a note's text.
     */
    private const array JOURNAL_DETAIL_KEYS = [
        'title',
        'text',
        'name',
        'body',
    ];

    /**
     * Makes the hook call out of a hook payload.
     */
    public function callOf(array $payload): HookCall
    {
        $hook = HookPayload::fromArray($payload);

        $toolName = $hook->toolName();
        $toolType = $this->toolTypeOf($toolName);
        $toolSummary = $this->detailOf($hook);
        $event = $hook->eventName();
        $shellCall = $this->shellCallOf($hook);

        return new HookCall(
            $event,
            $toolName,
            $shellCall,
            $payload,
            $toolType,
            $toolSummary,
        );
    }

    /**
     * The few words of the tool's input that say what the call does; none for a tool this program names no key for.
     *
     * @return Option<string>
     */
    private function detailOf(HookPayload $hook): Option
    {
        foreach ($this->detailKeysOf($hook->toolName()) as $key) {
            $detail = Option::fromValue($hook->toolInputText($key))->filterNot($this->isBlank(...));

            if ($detail->isDefined()) {
                return $detail;
            }
        }

        return None::create();
    }

    /**
     * The inputs of the tool that may say what a call does, in the order they are tried; none for a tool this program
     * names no key for.
     *
     * @return list<string>
     */
    private function detailKeysOf(string $toolName): array
    {
        if (str_starts_with($toolName, self::JOURNAL_TOOL_PREFIX)) {
            return self::JOURNAL_DETAIL_KEYS;
        }

        if (array_key_exists($toolName, static::TOOL_DETAILS)) {
            return [
                static::TOOL_DETAILS[$toolName],
            ];
        }

        return [];
    }

    /**
     * Whether the text holds nothing.
     */
    private function isBlank(string $text): bool
    {
        return trim($text) === '';
    }

    /**
     * What the tool does: one of the journal's own tools, or what this program says of its own.
     */
    private function toolTypeOf(string $toolName): ToolType
    {
        if (str_starts_with($toolName, self::JOURNAL_TOOL_PREFIX)) {
            return ToolType::Journal;
        }

        return static::TOOL_TYPES[$toolName] ?? ToolType::Other;
    }

    /**
     * Gives the stdout, stderr and exit code that answer a hook call.
     */
    public function replyOf(HookCall $call, HookResponse $response): array
    {
        if ($response->decision === HookDecision::Stop) {
            $stop = [
                'continue' => false,
                'stopReason' => $response->reason->get(),
            ];

            return [
                'stdout' => json_encode($stop, JSON_THROW_ON_ERROR),
                'stderr' => '',
                'exitCode' => 0,
            ];
        }

        if ($response->decision === HookDecision::Deny) {
            return [
                'stdout' => '',
                'stderr' => $response->reason->get(),
                'exitCode' => self::REFUSED_EXIT_CODE,
            ];
        }

        return $this->passedReplyOf($call, $response);
    }

    /**
     * Gives the reply to a hook call that lets the program go on: the context lines it reads, as JSON for a finished
     * tool. A program that cannot run a rewritten shell line runs the line it asked for.
     *
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    protected function passedReplyOf(HookCall $call, HookResponse $response): array
    {
        $isToolFinished = HookType::tryFrom($call->event) === HookType::ToolFinished;

        $hasToolFinishedContext = $isToolFinished && $response->context !== '';

        if ($hasToolFinishedContext) {
            return $this->toolFinishedReplyOf($response);
        }

        return [
            'stdout' => $response->context,
            'stderr' => '',
            'exitCode' => 0,
        ];
    }

    /**
     * The reply to a finished tool with context lines, which a program reads only from the hook's JSON output.
     *
     * @return array{stdout: string, stderr: string, exitCode: int}
     */
    private function toolFinishedReplyOf(HookResponse $response): array
    {
        $output = [
            'hookEventName' => HookType::ToolFinished->value,
            'additionalContext' => $response->context,
        ];

        return [
            'stdout' => json_encode(['hookSpecificOutput' => $output], JSON_THROW_ON_ERROR),
            'stderr' => '',
            'exitCode' => 0,
        ];
    }

    /**
     * What the shell tool printed, as this provider reports its tool response.
     */
    abstract protected function outputOf(HookPayload $hook): string;

    /**
     * Gives the shell call the payload holds, or none when the tool is not the shell.
     *
     * @return Option<ShellCall>
     */
    private function shellCallOf(HookPayload $hook): Option
    {
        if (! $hook->isShellTool()) {
            return None::create();
        }

        $output = Option::fromValue($this->outputOf($hook), '');

        return new Some(new ShellCall($hook->toolCallId(), $hook->shellCommand(), $output));
    }
}

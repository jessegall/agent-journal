<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Drivers\JsonHookProtocol;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * Codex's hooks: its shell tool reports what it printed as one text.
 */
final readonly class HookProtocol extends JsonHookProtocol
{
    /**
     * The options that have Codex write a summary of its reasoning, which the chat shows as its thinking.
     */
    public const array REASONING_SUMMARY_ARGUMENTS = ['--config', 'model_reasoning_summary="auto"'];

    /**
     * The setting that switches off the search with which Codex opens web pages, for an agent that is kept from the web.
     */
    public const string WITHOUT_WEB = 'web_search="disabled"';

    /**
     * What Codex calls the id of the tool call in a request to a tool of the journal.
     */
    private const string TOOL_CALL_META = 'callId';

    /**
     * Codex's tools by what they do: it edits files through apply_patch, reads them through the shell and opens web pages
     * with its search.
     */
    protected const array TOOL_TYPES = [
        'apply_patch' => ToolType::Write,
        'Bash' => ToolType::Shell,
        'web_search' => ToolType::Web,
        'spawn_agent' => ToolType::Subagent,
        'collaborationspawn_agent' => ToolType::Subagent,
    ];

    /**
     * The key of each tool's input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [
        'Bash' => 'command',
        'web_search' => 'query',
        'spawn_agent' => 'task_name',
        'collaborationspawn_agent' => 'task_name',
    ];

    /**
     * The files an apply_patch names in its patch, also when the shell runs it.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    #[Override]
    protected function targetPathsOf(HookPayload $hook): array
    {
        return CodexPatch::of($hook)->paths();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(HookPayload $hook): Option
    {
        return $hook->responseText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallIdOf(array $meta): Option
    {
        return Option::fromValue($meta[self::TOOL_CALL_META] ?? null)->filter(is_string(...));
    }

    /**
     * The options that set how hard Codex reasons; none when the start leaves it to the driver.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function effortArguments(DriverStartOptions $start): array
    {
        return $start->effort->map(static fn (DriverEffort $effort): array => [
            '--config',
            "model_reasoning_effort=\"{$effort->key()}\"",
        ])->getOrElse([]);
    }

    /**
     * Gives the answer to a hook call. Codex passes over a stop before a tool, so it gets a refusal of that tool
     * there.
     */
    #[Override]
    public function replyOf(HookCall $call, HookResponse $response): array
    {
        if ($response->decision->is(HookDecision::Stop) && $call->isOf(HookType::ToolRequested)) {
            return parent::replyOf($call, new HookResponse(HookDecision::Deny, $response->reason));
        }

        return parent::replyOf($call, $response);
    }

    /**
     * The options that set after how many tokens Codex compacts its context; none when the start leaves it to the driver.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function compactionArguments(DriverStartOptions $start): array
    {
        if ($start->compactWindow === 0) {
            return [];
        }

        return ['--config', 'model_auto_compact_token_limit='.$start->compactWindow];
    }

    /**
     * The options that leave the project's own instruction files unread when the journal brings its instructions; none
     * when it brings none.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function instructionArguments(DriverStartOptions $start): array
    {
        return $start->instructionsFolder->map(static fn (): array => [
            '--config',
            'project_doc_max_bytes=0',
        ])->getOrElse([]);
    }

    /**
     * The options that switch both shells off for an agent whose folder is on another machine; none for any other.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function toolArguments(DriverStartOptions $start): array
    {
        if ($start->hasDriverTools) {
            return [];
        }

        return ['--config', 'features.shell_tool=false', '--config', 'features.unified_exec=false'];
    }

    /**
     * The options that switch off the search with which Codex opens web pages; none for an agent that opens them.
     *
     * @param  DriverStartOptions  $start
     * @return list<string>
     */
    public static function webArguments(DriverStartOptions $start): array
    {
        if ($start->hasWebTools) {
            return [];
        }

        return ['--config', self::WITHOUT_WEB];
    }
}

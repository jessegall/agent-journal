<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Drivers\JsonHookProtocol;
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
}

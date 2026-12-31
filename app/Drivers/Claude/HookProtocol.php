<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Claude\Exceptions\HookOutputMissing;
use App\Drivers\HookPayload;
use App\Drivers\JsonHookProtocol;
use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ScriptReply;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Drivers\Subagents\NativeSubagentMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\BackgroundEnd;
use App\Engine\States\Enums\HookType;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Arr;
use Override;

/**
 * Claude's hooks: its shell tool reports what it printed as stdout and stderr.
 */
#[Scoped]
final readonly class HookProtocol extends JsonHookProtocol
{
    /**
     * How long Claude waits for a command: one that takes longer goes on in the background, and Claude goes on by itself
     * when it ends.
     */
    private const int FOREGROUND_MILLISECONDS = 30_000;

    /**
     * The input of the message tool that names the agent it is for: the id of a native child, or its parent.
     */
    private const string RECIPIENT = 'to';

    /**
     * The input of the message tool that holds the words.
     */
    private const string WORDS = 'message';

    /**
     * What a native child calls the agent that started it.
     */
    private const string PARENT = 'main';

    /**
     * What a prompt holds when Claude put a notice of its own in it.
     */
    private const string NOTICE_MARK = '<system-reminder>';

    /**
     * The payload key of what still runs as a turn stops.
     */
    private const string RUNNING_TASKS = 'background_tasks';

    /**
     * The payload key of the notices the hook relay found in the agent's transcript.
     */
    private const string BACKGROUND_ENDS = 'journal_background_ends';

    /**
     * The key of the hook under which the hook script sends what those commands printed, by the id of their call.
     */
    private const string BACKGROUND_OUTPUTS = 'journal_background_outputs';

    /**
     * The payload key of the ids of the calls Claude itself or the user refused after the journal allowed them, found by
     * the hook relay in the agent's transcript.
     */
    private const string REFUSED_CALLS = 'journal_refused_calls';

    /**
     * The tool that loads the descriptions of other tools into the conversation.
     */
    private const string SEARCH_TOOL = 'ToolSearch';

    /**
     * The tool that puts questions to the user, the input that holds them and the words of each.
     */
    private const string ASKING_TOOL = 'AskUserQuestion';

    private const string QUESTIONS = 'questions';

    private const string QUESTION = 'question';

    /**
     * The tool that has the user approve a plan.
     */
    private const string PLAN_TOOL = 'ExitPlanMode';

    /**
     * The names Claude has used for the tool that stops a background command.
     */
    private const array STOP_TOOLS = ['TaskStop', 'KillShell', 'KillBash'];

    /**
     * The inputs that name the background command to stop.
     */
    private const array STOPPED_ID_FIELDS = ['task_id', 'shell_id'];

    /**
     * The input of the shell tool that says what the command does.
     */
    private const string PURPOSE = 'description';

    /**
     * The start of a prompt Claude made itself: the report of a background task, a message of another agent or session,
     * or a line of the journal's channel.
     */
    private const string DRIVER_PROMPT_PATTERN = '/\A<(task-notification>|(agent|teammate|cross-session)-message\s|channel\s+source="journal-channel")/';

    /**
     * A path in the worktree Claude makes for a native child, named by the child's id, whole or from the project.
     */
    private const string SUBAGENT_WORKTREE_PATTERN = '#\A(.*/)?\.claude/worktrees/agent-(?<child>[^/]+)/(?<path>.+)\z#';

    /**
     * What Claude calls the id of the tool call in a request to a tool of the journal.
     */
    private const string TOOL_CALL_META = 'claudecode/toolUseId';

    /**
     * Claude's tools by what they do; Bash may read or write.
     */
    public const array TOOL_TYPES = [
        'Read' => ToolType::Read,
        'Glob' => ToolType::Read,
        'Grep' => ToolType::Read,
        'LS' => ToolType::Read,
        'WebFetch' => ToolType::Web,
        'WebSearch' => ToolType::Web,
        'ToolSearch' => ToolType::Read,
        'Write' => ToolType::Write,
        'Edit' => ToolType::Write,
        'MultiEdit' => ToolType::Write,
        'NotebookEdit' => ToolType::Write,
        'Bash' => ToolType::Shell,
        'Monitor' => ToolType::Shell,
        'Task' => ToolType::Agent,
        'Agent' => ToolType::Agent,
        'Workflow' => ToolType::Agent,
        'Skill' => ToolType::Skill,
    ];

    /**
     * The key of each tool's input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [
        'Bash' => 'command',
        'Monitor' => 'command',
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
        'Skill' => 'skill',
        'SendMessage' => 'summary',
    ];

    /**
     * The first question Claude puts to its user, or whether the user approves its plan.
     */
    #[Override]
    protected function questionOf(HookPayload $hook): Option
    {
        return $hook->toolName()->flatMap(static fn (string $tool): Option => match ($tool) {
            self::ASKING_TOOL => Option::fromArraysValue($hook->toolInputTexts(self::QUESTIONS, self::QUESTION), 0),
            self::PLAN_TOOL => new Some(__('core.drivers.claude.plan_question')),
            default => new None(),
        });
    }

    /**
     * The call with Claude's reports of background commands, in a prompt or in the transcript of an agent at work, and
     * with the calls it refused.
     */
    #[Override]
    public function callOf(array $payload, Option $projectFolder = new None()): HookCall
    {
        $call = parent::callOf($payload, $projectFolder);
        $ends = self::backgroundEndsIn($call, $payload);
        $isMoved = $this->isMovedToBackground($call);
        $stoppedId = $this->stoppedBackgroundId($call);
        $refusedIds = array_filter((array) ($payload[self::REFUSED_CALLS] ?? []), is_string(...));

        $reported = $call
            ->withBackgroundWork($isMoved, $ends, $stoppedId)
            ->withRefusedCalls(array_values($refusedIds));

        if ($call->toolName->select(self::SEARCH_TOOL)->isDefined()) {
            return $reported->asToolSearch();
        }

        return $reported;
    }

    /**
     * Claude loads the description of a tool with a search of its own, before it uses that tool.
     */
    #[Override]
    protected function loadedToolsOf(HookPayload $hook): array
    {
        if ($hook->toolName()->select(self::SEARCH_TOOL)->isDefined()) {
            return $hook->foundTools();
        }

        return parent::loadedToolsOf($hook);
    }

    /**
     * The ends of background commands Claude reports in the prompt and in the transcript, each with what it printed.
     *
     * @param  HookCall  $call
     * @param  array<array-key, mixed>  $payload
     * @return list<BackgroundEnd>
     */
    private static function backgroundEndsIn(HookCall $call, array $payload): array
    {
        $notices = [$call->promptText(), ...(array) ($payload[self::BACKGROUND_ENDS] ?? [])];
        $prompt = implode(PHP_EOL, array_filter($notices, is_string(...)));
        $outputs = array_filter((array) ($payload[self::BACKGROUND_OUTPUTS] ?? []), is_string(...));

        return BackgroundNotice::endsIn($prompt, $outputs);
    }

    /**
     * Whether Claude reports a background command id in its structured or plain answer.
     */
    private function isMovedToBackground(HookCall $call): bool
    {
        $isMonitor = $call->toolName->select('Monitor')->isDefined();
        $idField = $isMonitor ? 'taskId' : 'backgroundTaskId';

        $commandId = Option::fromArraysValue($call->payload, 'tool_response')
            ->filter(is_array(...))
            ->flatMap(Option::fromArraysValue(?, $idField))
            ->filter(is_string(...));

        return $commandId->isDefined() || $call->responseText()->filter(BackgroundedResponse::isIn(...))->isDefined();
    }

    /**
     * The id of the background command Claude stopped successfully, if any.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function stoppedBackgroundId(HookCall $call): Option
    {
        $isStopTool = $call->toolName->filter(in_array(?, self::STOP_TOOLS, true))->isDefined();
        $hasFinished = ! $call->isFailedTool && $call->isOf(HookType::ToolFinished);

        if (! $isStopTool || ! $hasFinished) {
            return new None();
        }

        $input = Arr::only($call->toolInput(), self::STOPPED_ID_FIELDS);
        $stoppedId = array_first($input);

        return Option::fromValue($stoppedId)
            ->filter(static fn (mixed $id): bool => is_string($id) && ctype_alnum($id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function runsRewrittenShellLines(): bool
    {
        return true;
    }

    /**
     * Claude puts notices into a prompt, and gives a finished background task, a message of another agent or a line of
     * the journal's channel as a prompt of its own.
     */
    #[Override]
    public static function isDriverFeedback(string $prompt): bool
    {
        return str_contains($prompt, self::NOTICE_MARK) || preg_match(self::DRIVER_PROMPT_PATTERN, $prompt) === 1;
    }

    /**
     * The prompts Claude scheduled with a cron job or for one later moment; a listing of its cron jobs gives every one
     * it has.
     */
    #[Override]
    public static function scheduledPromptsOf(string $toolName, array $payload): array
    {
        $prompts = match ($toolName) {
            'CronCreate', 'ScheduleWakeup' => [data_get($payload, 'tool_input.prompt')],
            'CronList' => (array) data_get($payload, 'tool_response.jobs.*.prompt', []),
            default => [],
        };

        $texts = array_filter($prompts, is_string(...));
        $trimmed = array_map(trim(...), $texts);

        return array_values($trimmed);
    }

    /**
     * Claude names the shells, monitors and native agents that still run with every stop.
     */
    #[Override]
    public static function tasksBesideTurn(array $payload): array
    {
        $tasks = (array) data_get($payload, self::RUNNING_TASKS, []);

        return array_values(array_map(self::besideTaskOf(...), $tasks));
    }

    /**
     * One task as Claude names it with a stop.
     */
    private static function besideTaskOf(mixed $task): BesideTask
    {
        return new BesideTask(
            (string) data_get($task, 'description', data_get($task, 'type')),
            Option::fromValue(data_get($task, 'command')),
            data_get($task, 'type') === 'monitor',
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pathInNativeWorktree(string $path): string
    {
        if (preg_match(self::SUBAGENT_WORKTREE_PATTERN, $path, $match) !== 1) {
            return $path;
        }

        return $match['path'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeOfWorktree(string $path): Option
    {
        if (preg_match(self::SUBAGENT_WORKTREE_PATTERN, $path, $match) !== 1) {
            return None::create();
        }

        return new Some($match['child']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endsFailedServerTools(): bool
    {
        return true;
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
     * A native child writes to its agent with the message tool, and so does the agent to the child, by its id.
     */
    #[Override]
    public function nativeMessageOf(array $payload): Option
    {
        $hook = HookPayload::fromArray($payload);

        if ($hook->toolName()->select(__('core.drivers.claude.hook_protocol.message_tool'))->isEmpty() || ! $hook->isToolSuccess()) {
            return new None();
        }

        $recipient = $hook->toolInputText(self::RECIPIENT)->getOrElse(self::PARENT);
        $words = $hook->toolInputText(self::WORDS)->getOrElse('');
        $isByChild = $hook->agentId()->isDefined();

        // What one child writes to another is nothing between an agent and its child.
        if ($isByChild !== ($recipient === self::PARENT)) {
            return new None();
        }

        return $this->identityOf($hook, new Some($hook->agentId()->getOrElse($recipient)))->map(
            static fn (NativeSubagentIdentity $child): NativeSubagentMessage => new NativeSubagentMessage(
                $child,
                $isByChild,
                $words,
            ),
        );
    }

    /**
     * Claude shows the user the system message of a hook's JSON output, and reads the context lines from that output when
     * there is one.
     */
    #[Override]
    public function withShownContext(ScriptReply $reply, HookCall $call, HookResponse $response): ScriptReply
    {
        if ($response->decision->isRefusal()) {
            return $reply;
        }

        $shownReply = $reply;

        foreach ($response->context as $context) {
            $isToolHook = $call->isOf(HookType::ToolRequested) || $call->isOf(HookType::ToolFinished);

            if ($isToolHook) {
                $printed = $shownReply->stdout->getOrThrow(HookOutputMissing::forContext());
                $output = json_decode($printed, true, flags: JSON_THROW_ON_ERROR);
            } else {
                $output = [
                    'hookSpecificOutput' => [
                        'hookEventName' => $call->event,
                        'additionalContext' => $context,
                    ],
                ];
            }

            $shown = json_encode([
                ...$output,
                'systemMessage' => $context,
            ], JSON_THROW_ON_ERROR);

            $shownReply = new ScriptReply($shownReply->exitCode, new Some($shown), $shownReply->stderr);
        }

        return $shownReply;
    }

    /**
     * Claude shows a refusal whole, and a stop's context as one line of what the hook says.
     */
    #[Override]
    public function shortStopOf(HookCall $call, string $line): ScriptReply
    {
        $output = [
            'hookEventName' => $call->reportedEvent(),
            'additionalContext' => $line,
        ];

        $printed = json_encode(['hookSpecificOutput' => $output], JSON_THROW_ON_ERROR);

        return new ScriptReply(stdout: new Some($printed));
    }

    /**
     * Claude reads a tool hook's context lines, and runs a rewritten shell line in place of the one it requested, only
     * from the hook's own output.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return ScriptReply
     */
    #[Override]
    protected function passedReplyOf(HookCall $call, HookResponse $response): ScriptReply
    {
        $isToolRequest = $call->isOf(HookType::ToolRequested);
        $hasHookOutput = $response->shellCommand->isDefined() || $response->context->isDefined();

        $isPassedOn = ! $isToolRequest || ! $hasHookOutput;

        if ($isPassedOn) {
            return parent::passedReplyOf($call, $response);
        }

        $output = [
            'hookEventName' => HookType::ToolRequested->value,
            ...$this->rewriteOf($call, $response),
        ];

        foreach ($response->context as $context) {
            $output['additionalContext'] = $context;
        }

        $printed = json_encode(['hookSpecificOutput' => $output], JSON_THROW_ON_ERROR);

        return new ScriptReply(stdout: new Some($printed));
    }

    /**
     * The part of the reply that has Claude run the rewritten shell line; nothing when the line was not rewritten. A
     * native child keeps the time limit it gave its command, and so does a command started in the background, which Claude
     * would otherwise end when that limit is over.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return array<string, mixed>
     */
    private function rewriteOf(HookCall $call, HookResponse $response): array
    {
        if ($response->shellCommand->isEmpty()) {
            return [];
        }

        $input = [
            ...$call->toolInput(),
            'command' => $response->shellCommand->get(),
        ];

        $isInBackground = ($input['run_in_background'] ?? false) === true;

        if (! $call->isNativeTool() && ! $isInBackground) {
            $input['timeout'] = self::FOREGROUND_MILLISECONDS;
        }

        return [
            'permissionDecision' => 'allow',
            'updatedInput' => $input,
        ];
    }

    /**
     * Claude still runs a requested tool when only the turn ends, so that tool is refused as well.
     */
    #[Override]
    protected function stopOf(HookCall $call, string $reason): array
    {
        $stop = parent::stopOf($call, $reason);

        if (! $call->isOf(HookType::ToolRequested)) {
            return $stop;
        }

        return [
            ...$stop,
            'hookSpecificOutput' => [
                'hookEventName' => 'PreToolUse',
                'permissionDecision' => 'deny',
                'permissionDecisionReason' => $reason,
            ],
        ];
    }

    /**
     * Claude writes with each command what it does.
     */
    #[Override]
    protected function purposeOf(HookPayload $hook): Option
    {
        if ($hook->toolName()->select(__('core.drivers.claude.hook_protocol.shell_tool'))->isEmpty()) {
            return new None();
        }

        return $hook->toolInputText(self::PURPOSE);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function webPagesOf(HookPayload $hook): array
    {
        return $hook->responseWebPages();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(HookPayload $hook): Option
    {
        $printed = [...$hook->responseStdout(), ...$hook->responseStderr()];

        return Option::fromValue(implode($printed));
    }
}

<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Dto\HookToolUse;
use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalTool;
use App\Engine\Drivers\ScriptReply;
use App\Engine\Drivers\ShellCall;
use App\Engine\Drivers\Subagents\NativeSubagentIdentity;
use App\Engine\Drivers\Subagents\NativeSubagentSighting;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use Illuminate\Support\Str;
use Override;

/**
 * Hooks whose payload is the JSON that Claude and Codex both send: the event, the tool and, for the shell tool, its
 * command. A refused tool call exits with 2 and writes the reason to standard error.
 */
abstract readonly class JsonHookProtocol implements ProviderHookProtocol
{
    private const int REFUSED_EXIT_CODE = 2;

    /**
     * What each of this driver's own tools does, by the name the driver gives it; any other tool is another kind.
     */
    public const array TOOL_TYPES = [];

    /**
     * The key of each of this driver's tools' input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [];

    /**
     * What the name of an input ends in that holds the path of a file.
     */
    private const string FILE_INPUT_END = '_path';

    /**
     * The input that holds the file or folder a tool searches in.
     */
    private const string SEARCHED_PATH = 'path';

    /**
     * The input of a tool that lists files by a pattern, which may say where it begins.
     */
    private const string LISTING_PATTERN = 'pattern';

    /**
     * The tool that lists files by a pattern.
     */
    private const string LISTING_TOOL = 'Glob';

    /**
     * How a pattern that says where it begins starts.
     */
    private const array PATTERN_PLACES = ['/', '~/', '../'];

    /**
     * The inputs of a journal tool that say what it is about, the first given wins: a record's title, a note's text.
     */
    private const array JOURNAL_DETAIL_KEYS = ['title', 'text', 'name', 'body'];

    /**
     * Makes the hook call out of a hook payload.
     */
    #[Override]
    public function callOf(array $payload, Option $projectFolder = new None()): HookCall
    {
        $hook = HookPayload::fromArray($payload);

        $toolName = $hook->toolName();

        return new HookCall(
            $hook->callEvent(),
            $payload,
            $this->toolTypeOf($toolName),
            $this->targetFilesOf($hook, $projectFolder),
            $hook->isFailedTool(),
            loadedTools: $this->loadedJournalToolsOf($hook),
            toolName: $toolName,
            shellCall: $this->shellCallOf($hook),
            toolSummary: $this->detailOf($hook),
            filePaths: $this->filePathsOf($hook),
            toolFailures: $hook->toolFailures(),
            question: $this->questionOf($hook),
            besideTasks: static::tasksBesideTurn($payload),
        );
    }

    /**
     * The journal's tools whose description the agent has in its conversation, as the finished tool of the hook shows; by
     * the journal's own names.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    private function loadedJournalToolsOf(HookPayload $hook): array
    {
        if (! $hook->isEvent(HookType::ToolFinished)) {
            return [];
        }

        $journalTools = array_filter($this->loadedToolsOf($hook), JournalTool::isNamed(...));

        return array_values(array_map(JournalTool::nameOf(...), $journalTools));
    }

    /**
     * The tools whose description the finished tool of the hook shows the agent to have: the one it used, as an agent looks
     * a tool up before it uses it.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    protected function loadedToolsOf(HookPayload $hook): array
    {
        return [...$hook->toolName()];
    }

    /**
     * What the payload says about the tool it is about.
     */
    #[Override]
    public function toolUseOf(array $payload): HookToolUse
    {
        $hook = HookPayload::fromArray($payload);

        return new HookToolUse(
            $hook->toolCallId(),
            $hook->toolInputJson(),
            $hook->responseJson(),
            $hook->printedText(),
            $this->webPagesOf($hook),
            $this->handedWorkOf($hook),
            $this->purposeOf($hook),
            $this->isAboutFile($hook),
            $hook->isFailedTool(),
        );
    }

    /**
     * What the agent wrote with the tool that it does; none for a driver that has no words with a tool.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    protected function purposeOf(HookPayload $hook): Option
    {
        return new None();
    }

    /**
     * What the driver asks its user with the tool; none for any other tool, or for a driver without such a tool.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    protected function questionOf(HookPayload $hook): Option
    {
        return new None();
    }

    /**
     * Whether the tool reads or changes the one file its input names.
     */
    private function isAboutFile(HookPayload $hook): bool
    {
        return $hook->toolName()
            ->filter(static fn (string $name): bool => str_ends_with(static::TOOL_DETAILS[$name]
                ?? '', self::FILE_INPUT_END))
            ->isDefined();
    }

    /**
     * The pages on the web the tool found; none for a driver that does not say them.
     *
     * @param  HookPayload  $hook
     * @return list<WebPage>
     */
    protected function webPagesOf(HookPayload $hook): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeOf(array $payload): Option
    {
        $hook = HookPayload::fromArray($payload);
        $isStart = $hook->isEvent(HookType::NativeStarted);
        $isChildEvent = $isStart || $hook->isEvent(HookType::NativeStopped);
        $isKnown = $isChildEvent && $hook->agentId()->isDefined() && $hook->sessionId()->isDefined();

        if (! $isKnown) {
            return None::create();
        }

        $sighting = [
            'occurrence' => $hook->agentId()->get(),
            'session' => $hook->sessionId()->get(),
            'isStarted' => $isStart,
            'name' => $hook->agentType(),
        ];

        return Some::create(NativeSubagentSighting::from($sighting));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function callingNativeOf(array $payload): Option
    {
        $hook = HookPayload::fromArray($payload);

        return self::identityOf($hook, $hook->agentId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatchedNativeOf(array $payload): Option
    {
        $hook = HookPayload::fromArray($payload);

        if (! $this->hasDispatchedSubagent($hook)) {
            return None::create();
        }

        return self::identityOf($hook, $hook->dispatchedAgentId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeMessageOf(array $payload): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pathInNativeWorktree(string $path): string
    {
        return $path;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeOfWorktree(string $path): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallIdOf(array $meta): Option
    {
        return None::create();
    }

    /**
     * The native child with the id, in the session of the hook; none without an id or a session.
     *
     * @param  HookPayload  $hook
     * @param  Option<string>  $agentId
     * @return Option<NativeSubagentIdentity>
     */
    protected static function identityOf(HookPayload $hook, Option $agentId = new None()): Option
    {
        foreach ($agentId as $id) {
            return $hook->sessionId()->map(
                static fn (string $session): NativeSubagentIdentity => new NativeSubagentIdentity($id, $session),
            );
        }

        return None::create();
    }

    /**
     * The work the tool of the hook gives a native child; none for a tool that starts none.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    private function handedWorkOf(HookPayload $hook): Option
    {
        if ($this->startsSubagent($hook)) {
            return $hook->handedWork();
        }

        return None::create();
    }

    /**
     * Whether the hook reports the finish of a tool that starts a native child.
     */
    private function hasDispatchedSubagent(HookPayload $hook): bool
    {
        return $hook->isEvent(HookType::ToolFinished) && $this->startsSubagent($hook);
    }

    /**
     * Whether the tool of the hook starts a native child.
     */
    private function startsSubagent(HookPayload $hook): bool
    {
        return $this->toolTypeOf($hook->toolName())->is(ToolType::Agent);
    }

    /**
     * The pattern of a listing, when it says where it begins.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    private function placedPatternOf(HookPayload $hook): array
    {
        return array_values(array_filter(
            [...$hook->toolInputText(self::LISTING_PATTERN)],
            Str::startsWith(?, self::PATTERN_PLACES),
        ));
    }

    /**
     * The files the tool is about to change, from the root of the project; from the agent's own folder while the root is
     * not known.
     *
     * @param  HookPayload  $hook
     * @param  Option<string>  $projectFolder
     * @return list<string>
     */
    private function targetFilesOf(HookPayload $hook, Option $projectFolder = new None()): array
    {
        $currentFolder = $hook->currentFolder();
        $root = $projectFolder->orElse($currentFolder);
        $paths = new ProjectPathResolver($root, $currentFolder);

        return array_map($paths->resolve(...), $this->targetPathsOf($hook));
    }

    /**
     * The files and folders a tool that reads or changes files is given, as the driver names them; none for any other.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    private function filePathsOf(HookPayload $hook): array
    {
        if ($this->toolTypeOf($hook->toolName())->isNot(ToolType::Read)) {
            return $this->targetPathsOf($hook);
        }

        $paths = [...$hook->toolInputText(self::SEARCHED_PATH)];

        if ($hook->toolName()->select(self::LISTING_TOOL)->isDefined()) {
            array_push($paths, ...$this->placedPatternOf($hook));
        }

        foreach ($this->detailKeysOf($hook->toolName()) as $key) {
            if (str_ends_with($key, self::FILE_INPUT_END)) {
                array_push($paths, ...$hook->toolInputText($key));
            }
        }

        return $paths;
    }

    /**
     * The files the tool is about to change, as the driver names them: the one path an edit tool is given; none for a
     * tool that changes no file.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    protected function targetPathsOf(HookPayload $hook): array
    {
        if ($this->toolTypeOf($hook->toolName())->isNot(ToolType::Write)) {
            return [];
        }

        $paths = [];

        foreach ($this->detailKeysOf($hook->toolName()) as $key) {
            array_push($paths, ...$hook->toolInputText($key));
        }

        return $paths;
    }

    /**
     * The few words of the tool's input that say what the call does; none for a tool this driver names no key for.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    protected function detailOf(HookPayload $hook): Option
    {
        foreach ($this->detailKeysOf($hook->toolName()) as $key) {
            $detail = $hook->toolInputText($key)->filterNot($this->isBlank(...));

            if ($detail->isDefined()) {
                return $detail;
            }
        }

        return None::create();
    }

    /**
     * The inputs of the tool that may say what a call does, in the order they are tried; none for a tool this driver
     * names no key for.
     *
     * @param  Option<string>  $toolName
     * @return list<string>
     */
    private function detailKeysOf(Option $toolName = new None()): array
    {
        foreach ($toolName as $name) {
            return $this->detailKeysNamed($name);
        }

        return [];
    }

    /**
     * The inputs of the named tool that may say what a call does, in the order they are tried.
     *
     * @param  string  $toolName
     * @return list<string>
     */
    private function detailKeysNamed(string $toolName): array
    {
        if (JournalTool::isNamed($toolName)) {
            return self::JOURNAL_DETAIL_KEYS;
        }

        if (array_key_exists($toolName, static::TOOL_DETAILS)) {
            return [static::TOOL_DETAILS[$toolName]];
        }

        return [];
    }

    /**
     * Whether the text holds nothing.
     */
    private function isBlank(string $text): bool
    {
        return Option::fromValue(trim($text))->isEmpty();
    }

    /**
     * What the tool does: one of the journal's own tools, or what this driver says of its own; another for a call about
     * no tool.
     *
     * @param  Option<string>  $toolName
     * @return ToolType
     */
    private function toolTypeOf(Option $toolName = new None()): ToolType
    {
        return $toolName->map($this->toolTypeNamed(...))->getOrElse(ToolType::Other);
    }

    /**
     * What the named tool does: one of the journal's own tools, or what this driver says of its own.
     */
    private function toolTypeNamed(string $toolName): ToolType
    {
        if (JournalTool::isNamed($toolName)) {
            return ToolType::Journal;
        }

        return static::TOOL_TYPES[$toolName] ?? ToolType::Other;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function runsRewrittenShellLines(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function isDriverFeedback(string $prompt): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function scheduledPromptsOf(string $toolName, array $payload): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tasksBesideTurn(array $payload): array
    {
        return [];
    }

    /**
     * Gives the stdout, stderr and exit code that answer a hook call.
     */
    #[Override]
    public function replyOf(HookCall $call, HookResponse $response): ScriptReply
    {
        if ($response->decision->is(HookDecision::Stop)) {
            $stopped = json_encode($this->stopOf($call, $response->reason->get()), JSON_THROW_ON_ERROR);

            return new ScriptReply(stdout: new Some($stopped));
        }

        if ($response->decision->is(HookDecision::Deny)) {
            return new ScriptReply(
                self::REFUSED_EXIT_CODE,
                stderr: new Some($response->reason->get()),
                isHeld: $response->isHeld && $call->isOf(HookType::ToolRequested),
            );
        }

        return $this->passedReplyOf($call, $response);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withShownContext(ScriptReply $reply, HookCall $call, HookResponse $response): ScriptReply
    {
        return $reply;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shortStopOf(HookCall $call, string $line): ScriptReply
    {
        return new ScriptReply(self::REFUSED_EXIT_CODE, stderr: new Some($line));
    }

    /**
     * What ends the turn, as the driver reads it.
     *
     * @param  HookCall  $call
     * @param  string  $reason
     * @return array<string, mixed>
     */
    protected function stopOf(HookCall $call, string $reason): array
    {
        return [
            'continue' => false,
            'stopReason' => $reason,
        ];
    }

    /**
     * Gives the reply to a hook call that lets the driver go on: the context lines it reads, as JSON for a tool hook. A driver that cannot run a rewritten shell line runs the line it was given.
     *
     * @param  HookCall  $call
     * @param  HookResponse  $response
     * @return ScriptReply
     */
    protected function passedReplyOf(HookCall $call, HookResponse $response): ScriptReply
    {
        $isToolHook = $call->isOf(HookType::ToolRequested) || $call->isOf(HookType::ToolFinished);

        $reply = new ScriptReply();

        foreach ($response->context as $context) {
            if ($isToolHook) {
                return $this->toolReplyOf($call, $context);
            }

            $reply = new ScriptReply(stdout: new Some($context));
        }

        return $reply;
    }

    /**
     * The reply to a tool hook with context lines, which a driver reads only from the hook's JSON output, under the event
     * it reported itself.
     *
     * @param  HookCall  $call
     * @param  string  $context
     * @return ScriptReply
     */
    private function toolReplyOf(HookCall $call, string $context): ScriptReply
    {
        $output = [
            'hookEventName' => $call->reportedEvent(),
            'additionalContext' => $context,
        ];

        $printed = json_encode(['hookSpecificOutput' => $output], JSON_THROW_ON_ERROR);

        return new ScriptReply(stdout: new Some($printed));
    }

    /**
     * What the shell tool printed, as this provider reports its tool response; none when it printed nothing.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    abstract protected function outputOf(HookPayload $hook): Option;

    /**
     * Gives the shell call the payload holds, or none when the provider's tools name the tool no shell.
     *
     * @param  HookPayload  $hook
     * @return Option<ShellCall>
     */
    private function shellCallOf(HookPayload $hook): Option
    {
        if ($this->toolTypeOf($hook->toolName())->isNot(ToolType::Shell)) {
            return None::create();
        }

        $output = $this->outputOf($hook);

        foreach ($hook->shellCommand() as $command) {
            return new Some(new ShellCall($command, $output, $hook->toolCallId()));
        }

        return None::create();
    }
}

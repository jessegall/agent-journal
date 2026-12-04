<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Access\Dtos\Operation;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\Dtos\FileChange;
use App\Agents\Inputs\Dtos\FileChanges;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopFailed;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolRequested;
use App\Drivers\Claude\Enums\ClaudeTool;
use App\Drivers\Contracts\DriverAdapter;
use App\Drivers\Contracts\DriverCall;
use App\Drivers\Exceptions\UnsupportedHook;
use App\Drivers\Hooks\Concerns\JudgesFinishedTools;
use App\Drivers\Hooks\DriverCapabilities;
use App\Drivers\Hooks\DriverReplies;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\HookEvent;
use App\Drivers\Hooks\Enums\RewriteSupport;
use App\Drivers\Hooks\Enums\ToolAllowance;
use App\Drivers\Hooks\Enums\ToolOutcome;
use App\Drivers\Hooks\GuardedCall;
use App\Drivers\Hooks\GuardedFiles;
use App\Drivers\Hooks\JournalToolCall;
use App\Drivers\Hooks\JournalTools;
use App\Drivers\Hooks\UnguardedCall;
use App\Drivers\Inputs\Dtos\CompactionDetails;
use App\Drivers\Inputs\Dtos\PromptDetails;
use App\Drivers\Inputs\Dtos\SessionEndDetails;
use App\Drivers\Inputs\Dtos\StopDetails;
use App\Processes\Contracts\ShellCommandParser;
use App\Processes\Enums\ShellDialect;
use App\Skills\Enums\ReadEvidence;
use App\States\HookReply;
use App\Support\Files\Enums\FileAccess;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Dtos\HookIdentity;

/**
 * Reads Claude Code's hook payloads into the journal's inputs and renders its answers as Claude Code replies.
 * A callback or tool it does not map is refused by name. A call the journal admits is answered allow, so the driver
 * asks no user.
 */
final readonly class ClaudeAdapter implements DriverAdapter
{
    use JudgesFinishedTools;

    public const string PROTOCOL = 'claude-code';

    /**
     * The tokens Claude Code's context holds at most, on which its fullness is measured.
     */
    private const int CONTEXT_WINDOW_TOKENS = 200000;

    private const string DRIVER = 'Claude Code';

    private const ToolAllowance ALLOWANCE = ToolAllowance::AllowDecision;

    /**
     * The tools of each recorded build that start or reach another agent.
     */
    public const array NATIVE_CHILD_TOOLS = [
        'Agent',
        'Task',
        'Workflow',
        'SendMessage',
        'ListAgents',
        'RemoteTrigger',
    ];

    public const array NATIVE_EVENTS = [
        'SessionStart',
        'UserPromptSubmit',
        'PreToolUse',
        'PostToolUse',
        'Stop',
        'StopFailure',
        'SessionEnd',
    ];

    public function __construct(
        private ShellCommandParser $parser,
        private JournalTools $journalTools,
        private GuardedFiles $files,
    ) {}

    public static function hookProtocol(): string
    {
        return self::PROTOCOL;
    }

    public function journalToolRules(): array
    {
        return ['mcp__journal__*'];
    }

    public function hookCommand(HookEvent $moment): string
    {
        $protocol = self::hookProtocol();

        return "journal-hook {$protocol} {$moment->value}";
    }

    /**
     * Claude Code writes <session id>.jsonl.
     */
    public function namesTranscriptOf(string $fileName, string $nativeId): bool
    {
        return $fileName === $nativeId.'.jsonl';
    }

    public function hasOutputsBesideTranscript(): bool
    {
        return true;
    }

    public static function nativeEvents(): array
    {
        return self::NATIVE_EVENTS;
    }

    public static function nativeChildTools(): array
    {
        return self::NATIVE_CHILD_TOOLS;
    }

    public function capabilities(): DriverCapabilities
    {
        return new DriverCapabilities(
            self::DRIVER,
            'Claude Code 2.1.323, hook payloads captured on 2026-11-17',
            [
                'onSessionStarted',
                'onPromptSubmitted',
                'onContextCompacted',
                'onShellCommandRequested',
                'onFileEditRequested',
                'onToolRequested',
                'onStopRequested',
                'onStopFailed',
                'onToolFinished',
                'onSkillLoaded',
                'onSessionEnded',
            ],
            RewriteSupport::WithoutApproval,
        );
    }

    public function withFileGuard(GuardedFiles $files): self
    {
        return clone ($this, ['files' => $files]);
    }

    public function callFor(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $hook = $this->measuredHook($hookInput, $hook);
        $event = $hookInput->event()->getOrCall(
            UnsupportedHook::throwing()->for(self::DRIVER, $hookInput->hookEventName),
        );

        return match ($event) {
            HookEvent::SessionStart => $this->startCall($hookInput, $hook),
            HookEvent::UserPromptSubmit => new GuardedCall(
                new PromptSubmitted(
                    $hook,
                    new PromptDetails(
                        $hookInput->nativePromptId() ?? $hook->hookId,
                        $hookInput->promptText(),
                        $hookInput->nativePromptId(),
                    ),
                ),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::prompt($reply, $texts),
            ),
            HookEvent::PreToolUse => $this->toolCall($hookInput, $hook),
            HookEvent::PostToolUse => $this->finishedCall($hookInput, $hook),
            HookEvent::Stop => new GuardedCall(
                new StopRequested($hook, new StopDetails(
                    $hook->hookId,
                    $hookInput->isAfterRefusedStop(),
                    $hookInput->closingWords(),
                )),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::stop($reply, $texts),
            ),
            HookEvent::StopFailure => new GuardedCall(
                new StopFailed($hook, $hookInput->errorText()),
                DriverReply::emptyObject(...),
            ),
            HookEvent::SessionEnd => new GuardedCall(
                new SessionEnded($hook, new SessionEndDetails($hookInput->endReason())),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::observation(
                    HookEvent::SessionEnd,
                    $reply,
                    $texts,
                ),
            ),
        };
    }

    public function renderShell(HookReply $reply, DriverToolInput $original, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplies::shell($reply, $original, RewriteSupport::WithoutApproval, self::ALLOWANCE, $texts);
    }

    public function renderStop(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplies::stop($reply, $texts);
    }

    /**
     * A start after a compaction is the compaction itself, identified by this callback's id, which its retries share.
     */
    /**
     * The hook with how full the context is, when the relay read the tokens it holds.
     */
    private function measuredHook(HookPayload $input, HookIdentity $hook): HookIdentity
    {
        $tokens = $input->contextTokens();

        if ($tokens === null) {
            return $hook;
        }

        $percent = min(100, intdiv($tokens * 100, self::CONTEXT_WINDOW_TOKENS));

        return $hook->measured($percent);
    }

    private function startCall(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $source = $hookInput->startSource();

        $input = $this->input($source, $hook, $hookInput);

        return new GuardedCall(
            $input,
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::observation(
                HookEvent::SessionStart,
                $reply,
                $texts,
            ),
        );
    }

    /**
     * After a call to the journal's own tools nothing walks the stack again; after any other tool the journal is told.
     */
    private function callsJournalTools(HookPayload $hookInput): bool
    {
        $tool = ClaudeTool::tryFrom($hookInput->toolNameText());

        return $this->journalTools->names($hookInput->toolNameText())
            || ($tool instanceof ClaudeTool && $tool->discoversJournalTools());
    }

    private function toolCall(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $journalCall = JournalToolCall::starting(self::ALLOWANCE);

        if ($this->journalTools->names($hookInput->toolNameText())) {
            return $journalCall;
        }

        $tool = ClaudeTool::named($hookInput->toolNameText());

        if ($tool->canReadResources()) {
            $this->journalTools->requireJournalResource(self::DRIVER, $hookInput);
        }

        if ($tool->discoversJournalTools()) {
            return $journalCall;
        }

        if ($tool->isFileReader()) {
            $paths = $hookInput->toolArguments()->presentTexts('file_path', 'path');

            return $this->files->callUnlessRefused(
                $hook,
                FileAccess::Read,
                $paths,
                fn () => $this->guardedTool($hook, $tool->operation($hookInput->toolArguments()), $hookInput),
            );
        }

        if ($tool === ClaudeTool::Bash) {
            $original = $hookInput->toolArguments();
            $command = $this->parser->parse($hookInput->argument('command'), ShellDialect::Bash);

            $requested = new ShellCommandRequested($hook, $command, $hookInput->workFolder());

            return $this->files->guardShell($hook, $command, fn () => $this->guardedCall($requested, $original));
        }

        if ($tool->changesFiles()) {
            $original = $hookInput->toolArguments();
            $path = $hookInput->argument('file_path', 'notebook_path');

            $edit = new FileEditRequested($hook, new FileChanges([new FileChange($path, $tool->fileOperation())]));

            return $this->files->callUnlessRefused(
                $hook,
                FileAccess::Write,
                [$path],
                fn () => $this->guardedCall($edit, $original),
            );
        }

        if ($tool->hasOwnTaskList() || $tool->loadsSkill()) {
            return new UnguardedCall(DriverReplies::allowTool([], self::ALLOWANCE));
        }

        return $this->guardedTool($hook, $tool->operation($hookInput->toolArguments()), $hookInput);
    }

    /**
     * A finished tool call: a skill the Skill tool loaded is reported as read whole; any other, a failed load included, is
     * judged as finished.
     */
    private function finishedCall(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $tool = ClaudeTool::tryFrom($hookInput->toolNameText());
        $isSkillLoaded = $tool?->loadsSkill() === true && $hookInput->toolOutcome() === ToolOutcome::Succeeded;

        if (! $isSkillLoaded) {
            return $this->finishedToolCall($hookInput, $hook);
        }

        $loaded = new SkillLoaded($hook, $hookInput->argument('skill'), ReadEvidence::ClaudeSkillTool);

        return new GuardedCall(
            $loaded,
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplies::observation(
                HookEvent::PostToolUse,
                $reply,
                $texts,
            ),
        );
    }

    /**
     * A tool call the walk judges by its declared operation; the ready bottom allows it only when the policy grants it.
     */
    private function guardedTool(HookIdentity $hook, Operation $operation, HookPayload $hookInput): DriverCall
    {
        $original = $hookInput->toolArguments();

        return new GuardedCall(
            new ToolRequested($hook, $operation),
            fn (HookReply $reply, AgentTextRenderer $texts) => $this->renderShell($reply, $original, $texts),
        );
    }

    private function input(
        ContextStartType $source,
        HookIdentity $hook,
        HookPayload $hookInput,
    ): ContextCompacted|SessionStarted {
        if ($source === ContextStartType::Compact) {
            return new ContextCompacted($hook, new CompactionDetails($hook->hookId));
        }

        return new SessionStarted($hook, $hookInput->startDetails());
    }

    /**
     * The tool call the journal guards, its reply drawn back as the driver's own shell or edit answer.
     */
    private function guardedCall(HookInput $requested, DriverToolInput $original): GuardedCall
    {
        return new GuardedCall(
            $requested,
            fn (HookReply $reply, AgentTextRenderer $texts) => $this->renderShell($reply, $original, $texts),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude;

use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\Dtos\FileChange;
use App\Agents\Inputs\Dtos\FileChangeList;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopFailed;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Drivers\Claude\Enums\ClaudeTool;
use App\Deprecated\Drivers\Contracts\DriverAdapter;
use App\Deprecated\Drivers\Contracts\DriverCall;
use App\Deprecated\Drivers\Exceptions\UnsupportedHook;
use App\Deprecated\Drivers\Hooks\Concerns\JudgesFinishedTools;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\DriverReplyShape;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Drivers\Hooks\Enums\ToolAllowance;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Drivers\Hooks\GuardedCall;
use App\Deprecated\Drivers\Hooks\GuardedFileValidator;
use App\Deprecated\Drivers\Hooks\JournalToolCall;
use App\Deprecated\Drivers\Hooks\JournalToolRecognizer;
use App\Deprecated\Drivers\Hooks\UnguardedCall;
use App\Deprecated\Drivers\Inputs\Dtos\PromptDetail;
use App\Deprecated\Drivers\Inputs\Dtos\SessionEndDetail;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Files\Enums\FileAccess;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Support\Inputs\Data\HookIdentity;

/**
 * Reads Claude Code's hook payloads into the journal's inputs and renders its answers as Claude Code replies.
 * A callback or tool it does not map is refused by name. A call the journal admits is answered allow, so the driver
 * asks no user.
 *
 * @deprecated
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

    public function __construct(
        private ShellCommandParser $parser,
        private JournalToolRecognizer $journalTools,
        private GuardedFileValidator $files,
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

    public static function nativeChildTools(): array
    {
        return self::NATIVE_CHILD_TOOLS;
    }

    public function capabilities(): DriverCapability
    {
        return new DriverCapability(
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

    public function withFileGuard(GuardedFileValidator $files): self
    {
        return clone ($this, ['files' => $files]);
    }

    public function callFor(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $measuredHook = $hookInput->measured($hook, self::CONTEXT_WINDOW_TOKENS);

        $event = $hookInput->event()->getOrCall(
            UnsupportedHook::throwing()->for(self::DRIVER, $hookInput->hookEventName),
        );

        return match ($event) {
            HookEvent::SessionStart => GuardedCall::sessionStart($hookInput, $measuredHook),
            HookEvent::UserPromptSubmit => new GuardedCall(
                new PromptSubmitted(
                    $measuredHook,
                    new PromptDetail(
                        $hookInput->nativePromptId() ?? $measuredHook->hookId,
                        $hookInput->promptText(),
                        $hookInput->nativePromptId(),
                    ),
                ),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::prompt($reply, $texts),
            ),
            HookEvent::PreToolUse => $this->toolCall($hookInput, $measuredHook),
            HookEvent::PostToolUse => $this->finishedCall($hookInput, $measuredHook),
            HookEvent::Stop => new GuardedCall(
                new StopRequested($measuredHook, new StopDetail(
                    $measuredHook->hookId,
                    $hookInput->isAfterRefusedStop(),
                    $hookInput->closingWords(),
                )),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::stop($reply, $texts),
            ),
            HookEvent::StopFailure => new GuardedCall(
                new StopFailed($measuredHook, $hookInput->errorText()),
                DriverReply::emptyObject(...),
            ),
            HookEvent::SessionEnd => new GuardedCall(
                new SessionEnded($measuredHook, new SessionEndDetail($hookInput->endReason())),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::observation(
                    HookEvent::SessionEnd,
                    $reply,
                    $texts,
                ),
            ),
        };
    }

    public function renderShell(HookReply $reply, DriverToolInput $original, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplyShape::shell(
            $reply,
            $original,
            RewriteSupport::WithoutApproval,
            ToolAllowance::AllowDecision,
            $texts,
        );
    }

    public function renderStop(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplyShape::stop($reply, $texts);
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
        $journalCall = JournalToolCall::starting(ToolAllowance::AllowDecision);

        if ($this->journalTools->names($hookInput->toolNameText())) {
            return $journalCall;
        }

        $tool = ClaudeTool::named($hookInput->toolNameText());

        if ($tool->canReadResources()) {
            $this->journalTools->assertJournalResource(self::DRIVER, $hookInput);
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

            return $this->files->guardShell($hook, $command, fn () => GuardedCall::forShell($requested, $original, $this));
        }

        if ($tool->changesFiles()) {
            $original = $hookInput->toolArguments();
            $path = $hookInput->argument('file_path', 'notebook_path');

            $edit = new FileEditRequested($hook, new FileChangeList([new FileChange($path, $tool->fileOperation())]));

            return $this->files->callUnlessRefused(
                $hook,
                FileAccess::Write,
                [$path],
                fn () => GuardedCall::forShell($edit, $original, $this),
            );
        }

        if ($this->isInternallyHandled($tool)) {
            return new UnguardedCall(DriverReplyShape::allowTool([], ToolAllowance::AllowDecision));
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
        $outcome = $this->finishedOutcome($hookInput);
        $isSkillLoaded = $tool?->loadsSkill() === true && $outcome === ToolOutcome::Succeeded;

        if (! $isSkillLoaded) {
            return $this->finishedToolCall($hookInput, $hook, $outcome);
        }

        $loaded = new SkillLoaded($hook, $hookInput->argument('skill'), ReadEvidence::ClaudeSkillTool);

        return new GuardedCall(
            $loaded,
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::observation(
                HookEvent::PostToolUse,
                $reply,
                $texts,
            ),
        );
    }

    private function finishedOutcome(HookPayload $hookInput): ToolOutcome
    {
        $response = $hookInput->toolResponse;

        if (! $this->isResponseArray($response)) {
            return ToolOutcome::Unknown;
        }

        foreach ([
            'success',
            'is_error',
            'interrupted',
        ] as $field) {
            if ($this->hasInvalidBooleanField($field, $response)) {
                return ToolOutcome::Unknown;
            }
        }

        $success = $response['success'] ?? null;
        $error = $response['is_error'] ?? null;
        $interrupted = $response['interrupted'] ?? null;

        return match (true) {
            $interrupted === true => ToolOutcome::Cancelled,
            $success === false || $error === true => ToolOutcome::Failed,
            $success === true || $error === false => ToolOutcome::Succeeded,
            default => ToolOutcome::Unknown,
        };
    }

    /**
     * A tool call the walk judges by its declared operation; the ready bottom allows it only when the policy grants it.
     */
    private function guardedTool(
        HookIdentity $hook,
        AccessOperationDeclaration $operation,
        HookPayload $hookInput,
    ): DriverCall {
        $original = $hookInput->toolArguments();

        return new GuardedCall(
            new ToolRequested($hook, $operation),
            fn (HookReply $reply, AgentTextRenderer $texts) => $this->renderShell($reply, $original, $texts),
        );
    }

    /**
     * The tool call the journal guards, its reply drawn back as the driver's own shell or edit answer.
     */

    /** @phpstan-assert-if-true array<array-key, mixed> $response */
    private function isResponseArray(mixed $response): bool
    {
        return is_array($response);
    }

    private function isInternallyHandled(mixed $tool): bool
    {
        return $tool->hasSeparateTaskList() || $tool->loadsSkill();
    }

    /** @param  array<array-key, mixed>  $response */
    private function hasInvalidBooleanField(string $field, array $response): bool
    {
        return array_key_exists($field, $response) && ! is_bool($response[$field]);
    }
}

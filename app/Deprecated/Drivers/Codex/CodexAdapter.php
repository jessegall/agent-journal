<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Inputs\Dtos\FileChangeList;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopRequested;
use App\Deprecated\Drivers\Codex\Enums\CodexTool;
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
use App\Deprecated\Drivers\Inputs\Dtos\PromptDetail;
use App\Deprecated\Drivers\Inputs\Dtos\SessionEndDetail;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\SkillFileReadValidator;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Files\Enums\FileAccess;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Spatie\LaravelData\Optional;
use App\Deprecated\Drivers\Codex\CodexDriver;

/**
 * Reads Codex's hook payloads into the journal's inputs and renders its answers as Codex replies. Codex takes a
 * rewritten command only with a native allow, which the journal never sends, so a rewrite is refused with the journal
 * run alternative.
 *
 * @deprecated
 */
final readonly class CodexAdapter implements DriverAdapter
{
    use JudgesFinishedTools;

    public const string PROTOCOL = 'codex';

    private const string DRIVER = 'Codex';

    /**
     * The tokens a Codex context holds at most when its rollout names no window; its reader sends the model's own.
     */
    private const int CONTEXT_WINDOW_TOKENS = 272000;

    public const array NATIVE_CHILD_TOOLS = [
        'collaboration.spawn_agent',
        'collaboration.wait_agent',
        'collaboration.send_message',
        'collaboration.followup_task',
        'collaboration.interrupt_agent',
        'collaboration.list_agents',
    ];

    public function __construct(
        private ShellCommandParser $parser,
        private JournalToolRecognizer $journalTools,
        private GuardedFileValidator $files,
        private SkillFileReadValidator $skillReads,
    ) {}

    public static function hookProtocol(): string
    {
        return self::PROTOCOL;
    }

    public function journalToolRules(): array
    {
        return [];
    }

    public function hookCommand(HookEvent $moment): string
    {
        $protocol = self::hookProtocol();

        return "journal-hook {$protocol} {$moment->value}";
    }

    /**
     * Codex writes rollout-<time>-<session id>.jsonl.
     */
    public function namesTranscriptOf(string $fileName, string $nativeId): bool
    {
        return str_starts_with($fileName, 'rollout-') && str_ends_with($fileName, '-'.$nativeId.'.jsonl');
    }

    /**
     * Codex keeps large tool outputs in the transcript.
     */
    public function hasOutputsBesideTranscript(): bool
    {
        return false;
    }

    public static function nativeChildTools(): array
    {
        return self::NATIVE_CHILD_TOOLS;
    }

    public function capabilities(): DriverCapability
    {
        return new DriverCapability(
            self::DRIVER,
            'Codex 0.165.0, hook payloads captured on 2026-11-17',
            [
                'onSessionStarted',
                'onPromptSubmitted',
                'onShellCommandRequested',
                'onFileEditRequested',
                'onStopRequested',
                'onToolFinished',
                'onSkillLoaded',
                'onSessionEnded',
            ],
            RewriteSupport::NeedsApproval,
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
            HookEvent::SessionEnd => new GuardedCall(
                new SessionEnded($measuredHook, new SessionEndDetail($hookInput->endReason())),
                fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::observation(
                    HookEvent::SessionEnd,
                    $reply,
                    $texts,
                ),
            ),
            HookEvent::StopFailure => throw UnsupportedHook::for(self::DRIVER, $hookInput->hookEventName),
        };
    }

    public function renderShell(HookReply $reply, DriverToolInput $original, AgentTextRenderer $texts): DriverReply
    {
        return DriverReplyShape::shell(
            $reply,
            $original,
            RewriteSupport::NeedsApproval,
            ToolAllowance::NoDecision,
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
        $tool = CodexTool::tryFrom($hookInput->toolNameText());

        return $this->journalTools->names($hookInput->toolNameText())
            || ($tool instanceof CodexTool && $tool->discoversJournalTools());
    }

    /**
     * A finished tool call: a shell line that read a handed skill's SKILL.md whole is reported as that skill loaded;
     * any other is judged as finished.
     */
    private function finishedCall(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $outcome = $this->finishedOutcome($hookInput);
        $skillKey = $this->skillReadBy($hookInput, $hook, $outcome);

        if ($skillKey === null) {
            return $this->finishedToolCall($hookInput, $hook, $outcome);
        }

        $loaded = new SkillLoaded($hook, $skillKey, ReadEvidence::FullFileRead);

        return new GuardedCall(
            $loaded,
            fn (HookReply $reply, AgentTextRenderer $texts) => DriverReplyShape::observation(
                HookEvent::PostToolUse,
                $reply,
                $texts,
            ),
        );
    }

    private function skillReadBy(HookPayload $hookInput, HookIdentity $hook, ToolOutcome $outcome): string|null
    {
        $tool = CodexTool::tryFrom($hookInput->toolNameText());
        $printed = $hookInput->toolResponse;

        if ($this->hasNoSuccessfulShellOutput($tool, $printed, $outcome)) {
            return null;
        }

        $command = $this->parser->parse($hookInput->argument('command'), ShellDialect::Bash);

        return $this->skillReads->readSkill($command, $printed, $hook->sessionId, CodexDriver::SKILLS_FOLDER);
    }

    private function finishedOutcome(HookPayload $hookInput): ToolOutcome
    {
        $response = $hookInput->toolResponse;

        if (! is_string($response)) {
            return ToolOutcome::Unknown;
        }

        $hasExitCode = preg_match('/\AExit code: (-?[0-9]+)(?:\r?\n|\z)/', $response, $exit) === 1;

        if (! $hasExitCode) {
            return ToolOutcome::Unknown;
        }

        if ($this->hasSuccessExitCode($exit)) {
            return ToolOutcome::Succeeded;
        }

        return ToolOutcome::Failed;
    }

    private function toolCall(HookPayload $hookInput, HookIdentity $hook): DriverCall
    {
        $journalCall = JournalToolCall::starting(ToolAllowance::NoDecision);

        if ($this->isJournalToolCall($hookInput)) {
            return $journalCall;
        }

        $tool = CodexTool::named($hookInput->toolNameText());

        // Typing into the agent's own running terminal starts nothing new, so it passes as the journal's tools do.
        if ($tool->writesToSeparateTerminal()) {
            return $journalCall;
        }

        if ($tool->canReadResources()) {
            $this->journalTools->assertJournalResource(self::DRIVER, $hookInput);
        }

        if ($tool->discoversJournalTools()) {
            return $journalCall;
        }

        $original = $hookInput->toolArguments();

        if ($tool->isShell()) {
            $command = $this->parser->parse($hookInput->argument('command'), ShellDialect::Bash);

            $requested = new ShellCommandRequested($hook, $command, $hookInput->workFolder());

            return $this->files->guardShell($hook, $command, fn () => GuardedCall::forShell($requested, $original, $this));
        }

        $changes = FileChangeList::fromPatch($hookInput->argument('command'));

        $edit = new FileEditRequested($hook, $changes);

        return $this->files->callUnlessRefused(
            $hook,
            FileAccess::Write,
            $changes->paths(),
            fn () => GuardedCall::forShell($edit, $original, $this),
        );
    }

    /**
     * The tool call the journal guards, its reply drawn back as the driver's own shell or edit answer.
     */

    /**
     * @param  array<array-key, mixed>|Optional|string|null  $printed
     *
     * @phpstan-assert-if-false =string $printed
     */
    private function hasNoSuccessfulShellOutput(
        CodexTool|null $tool,
        array|Optional|string|null $printed,
        ToolOutcome $outcome,
    ): bool {
        return $tool?->isShell() !== true || ! is_string($printed) || $outcome === ToolOutcome::Failed;
    }

    /** @param  array<array-key, mixed>  $exit */
    private function hasSuccessExitCode(array $exit): bool
    {
        return (int) $exit[1] === 0;
    }

    private function isJournalToolCall(HookPayload $hookInput): bool
    {
        return $this->journalTools->names($hookInput->toolNameText());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Contracts\HookInput;
use App\Agents\Inputs\AgentNarrated;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\Dtos\FileChange;
use App\Agents\Inputs\Dtos\FileChangeList;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Drivers\Inputs\Data\SessionStartDetail;
use App\Deprecated\Drivers\Inputs\Dtos\CompactionDetail;
use App\Deprecated\Drivers\Inputs\Dtos\PromptDetail;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Files\Enums\FileOperation;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use App\Deprecated\Support\Inputs\Data\ToolResult;
use Closure;
use Tests\Fixtures\Hooks\ListedCommandParser;

/**
 * A hook a state test's session sends: a shell line it wants to run, a file edit, a tool it finished or a stop, signed
 * for the session whose stack listens for it.
 */
final readonly class SessionHook
{
    /**
     * @param  Closure(HookIdentity): HookInput  $input
     */
    private function __construct(
        private string $signed,
        private string $hookId,
        private Closure $input,
        private int|null $contextPercent = null,
    ) {}

    /**
     * A shell line as the test's listed parser reads it.
     */
    public static function shell(string $line): self
    {
        return new self($line, 'hook-input', fn (HookIdentity $identity) => new ShellCommandRequested(
            $identity,
            new ListedCommandParser()->parse($line, ShellDialect::Bash),
            '/',
        ));
    }

    public static function toolFinished(string $command = 'ls'): self
    {
        return new self($command, 'hook-input', fn (HookIdentity $identity) => new ToolFinished(
            $identity,
            new ToolResult('Bash', ToolOutcome::Succeeded, new DriverToolInput(['command' => $command])),
        ));
    }

    /**
     * The driver starts the session's context afresh.
     */
    public static function sessionStarted(): self
    {
        return new self('', 'hook-input', fn (HookIdentity $identity) => new SessionStarted(
            $identity,
            new SessionStartDetail('vendor-session-1', ContextStartType::Start),
        ));
    }

    /**
     * The driver compacted the session's context, so the agent lost what it was told before.
     */
    public static function contextCompacted(): self
    {
        return new self('', 'hook-input', fn (HookIdentity $identity) => new ContextCompacted(
            $identity,
            new CompactionDetail('compaction-1'),
        ));
    }

    /**
     * A prompt handed to the agent before it starts its turn on it.
     */
    public static function prompt(string $text = 'Go on'): self
    {
        return new self($text, 'hook-input', fn (HookIdentity $identity) => new PromptSubmitted(
            $identity,
            new PromptDetail('prompt-1', $text),
        ));
    }

    /**
     * An edit of the files at these paths, in this order.
     */
    public static function fileEdit(string ...$paths): self
    {
        $changes = array_map(fn (string $path) => new FileChange($path, FileOperation::Edit), array_values($paths));

        $signed = implode(',', $paths);

        return new self(
            $signed,
            'hook-input',
            fn (HookIdentity $identity) => new FileEditRequested($identity, new FileChangeList($changes)),
        );
    }

    /**
     * The driver loaded one of the session's handed skills whole with its own skill tool.
     */
    public static function skillLoaded(string $skillKey): self
    {
        return new self(
            'skill',
            "skill-{$skillKey}",
            fn (HookIdentity $identity) => new SkillLoaded($identity, $skillKey, ReadEvidence::ClaudeSkillTool),
        );
    }

    public static function narrated(string $text): self
    {
        return new self($text, 'narration', fn (HookIdentity $identity) => new AgentNarrated($identity, $text));
    }

    /**
     * The stop at the end of the turn, a callback of its own for each turn.
     */
    public static function stop(string $turn = 'turn-1', string $closingWords = ''): self
    {
        return new self(
            'stop',
            "stop-{$turn}",
            fn (HookIdentity $identity) => new StopRequested($identity, new StopDetail($turn, false, $closingWords)),
        );
    }

    /**
     * The stop the agent tries again right after a refused one.
     */
    public static function stopAfterRefusal(): self
    {
        return new self(
            'stop again',
            'stop-again',
            fn (HookIdentity $identity) => new StopRequested($identity, new StopDetail('turn-1', true, '')),
        );
    }

    /**
     * The same hook, with the agent's context measured this full, as the relay reads it from the transcript.
     */
    public function measured(int $contextPercent): self
    {
        return new self($this->signed, $this->hookId, $this->input, $contextPercent);
    }

    /**
     * The hook's input, signed for the session of the stack target.
     */
    public function inputFor(StackTarget $target): HookInput
    {
        $inputDigest = hash('sha256', $this->signed);
        $identity = new HookIdentity(
            $target->agentId,
            $target->sessionId,
            $this->hookId,
            $inputDigest,
            $this->contextPercent,
        );

        return ($this->input)($identity);
    }
}

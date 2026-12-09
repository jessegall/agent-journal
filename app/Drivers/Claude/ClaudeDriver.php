<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\Claude\Dtos\ClaudeStreamLine;
use App\Drivers\Concerns\RunsInContainers;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\DriverContext;
use App\Drivers\Dtos\DriverFrame;
use App\Drivers\Dtos\DriverInput;
use App\Drivers\Enums\DriverFrameType;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;

/**
 * Claude Code as an agent's driver: its image is the base agent image with Claude Code and its settings. It answers
 * one message in print mode with the chosen model and effort, continuing the agent's latest native session, or, kept
 * between turns, speaks stream-json on its stdin and stdout.
 */
final readonly class ClaudeDriver implements DriverProtocol
{
    use NamesItsDockerfile;
    use RunsInContainers;

    /**
     * The name of Claude Code's credentials file, in its folder and in an account's.
     */
    public const string CREDENTIALS_FILE = '.credentials.json';

    /**
     * The name of the file an account signed in by API key keeps its key in.
     */
    public const string API_KEY_FILE = 'api-key';

    /**
     * The id of the control request that opens a kept Claude Code's stream.
     */
    private const string HANDSHAKE_REQUEST = 'initialize';

    /**
     * The id of the control request that stops the turn a kept Claude Code runs.
     */
    private const string INTERRUPT_REQUEST = 'interrupt';

    public function key(): DriverKey
    {
        return DriverKey::fromString('claude');
    }

    public function label(): string
    {
        return 'Claude Code';
    }

    public function markUrl(): string
    {
        return '/images/drivers/claude-code.svg';
    }

    public function markTone(): MarkTone
    {
        return MarkTone::Brand;
    }

    public function signInProtocols(): array
    {
        return [
            new ClaudeSignIn(),
            new ClaudeTokenSignIn(),
            new ClaudeKeySignIn(),
        ];
    }

    public function name(): string
    {
        return 'journal-agent-claude';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/resources/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        $command = [
            'claude',
            '--print',
            $run->prompt,
            '--model',
            $run->model,
            '--effort',
            $run->effort,
        ];

        $command = $run->continues ? [
            ...$command,
            '--continue',
        ] : $command;

        return $this->withAccountKey($command);
    }

    /**
     * Runs a container per turn under the journal's hooks; the kept Claude driver beside it keeps its stream.
     */
    public function takesKeptTurns(): bool
    {
        return false;
    }

    public function protocolCommand(DriverContext $context): array
    {
        $session = $context->isResumed ? '--resume' : '--session-id';

        return $this->withAccountKey([
            'claude',
            '--print',
            '--verbose',
            '--input-format',
            'stream-json',
            '--output-format',
            'stream-json',
            '--include-partial-messages',
            '--replay-user-messages',
            '--model',
            $context->model,
            '--effort',
            $context->effort,
            '--thinking-display',
            'summarized',
            $session,
            $context->resumeId,
        ]);
    }

    public function open(DriverContext $context): array
    {
        return [$this->controlRequest(self::HANDSHAKE_REQUEST)];
    }

    public function prompt(string $prompt, DriverContext $context): DriverInput
    {
        return DriverInput::json([
            'type' => 'user',
            'session_id' => '',
            'parent_tool_use_id' => null,
            'message' => ['role' => 'user', 'content' => $prompt],
        ]);
    }

    public function receive(string $line, DriverContext $context): array
    {
        $streamLine = ClaudeStreamLine::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));

        $isReady = $streamLine->isSuccessOf(self::HANDSHAKE_REQUEST);
        $thinking = $streamLine->thinkingText();

        return match (true) {
            $isReady => [new DriverFrame(DriverFrameType::Ready, $context->resumeId)],
            $thinking->isDefined() => [new DriverFrame(DriverFrameType::Thinking, $thinking->get())],
            $streamLine->isPromptReplay() => [new DriverFrame(DriverFrameType::PromptAccepted)],
            $streamLine->isSuccess() => [new DriverFrame(DriverFrameType::Completed, (string) $streamLine->result)],
            $streamLine->isResult() => [new DriverFrame(DriverFrameType::Failed, (string) $streamLine->subtype)],
            default => [],
        };
    }

    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput
    {
        return $this->controlRequest(self::INTERRUPT_REQUEST);
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.claude/'.self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return '/home/agent/.claude/skills';
    }

    /**
     * Whether its hooks report a skill it loaded: its Skill tool loads a handed skill whole and its hook reports it.
     */
    public function reportsSkillReads(): bool
    {
        return true;
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::PasteBack;
    }

    public function models(): array
    {
        return [
            'haiku',
            'sonnet',
            'opus',
            'fable',
        ];
    }

    public function efforts(): array
    {
        return [
            'low',
            'medium',
            'high',
        ];
    }

    public function defaultEffort(): string
    {
        return 'medium';
    }

    /**
     * The command run with the account's API key in its environment: an account signed in by API key keeps the key
     * beside empty credentials, and Claude Code reads it from there.
     *
     * @param  list<string>  $command
     * @return list<string>
     */
    private function withAccountKey(array $command): array
    {
        $key = self::ACCOUNT_FOLDER.'/'.self::API_KEY_FILE;

        return [
            'sh',
            '-c',
            "[ -s {$key} ] && export ANTHROPIC_API_KEY=\"\$(cat {$key})\"; exec \"\$@\"",
            'claude',
            ...$command,
        ];
    }

    private function controlRequest(string $subtype): DriverInput
    {
        return DriverInput::json([
            'type' => 'control_request',
            'request_id' => $subtype,
            'request' => ['subtype' => $subtype],
        ]);
    }
}

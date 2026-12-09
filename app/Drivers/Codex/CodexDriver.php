<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Docker\Concerns\NamesItsDockerfile;
use App\Drivers\AgentContainerService;
use App\Drivers\Codex\Dtos\CodexRpcLine;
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
use App\Mcp\Servers\BoostDocumentationServer;

/**
 * Codex as an agent's driver: its image is the base agent image with Codex and its settings. It answers one message
 * with exec, with the chosen model and reasoning effort, resuming the agent's latest native session, or, kept between
 * turns, runs its app server over JSON-RPC on its stdin and stdout; the container is its sandbox.
 */
final readonly class CodexDriver implements DriverProtocol
{
    use NamesItsDockerfile;
    use RunsInContainers;

    /**
     * The id of the request that opens or resumes a kept Codex's thread.
     */
    private const string THREAD_REQUEST = 'thread';

    /**
     * The id of the request that starts a turn of a kept Codex.
     */
    private const string TURN_REQUEST = 'turn';

    /**
     * A kept Codex asks no approval and runs unsandboxed, as exec does: the container is its sandbox.
     */
    private const array UNGUARDED = ['approvalPolicy' => 'never', 'sandbox' => 'danger-full-access'];

    /**
     * The name of Codex's login file, in its folder and in an account's.
     */
    public const string CREDENTIALS_FILE = 'auth.json';

    /**
     * Where Codex reads its skills inside the agent's container.
     */
    public const string SKILLS_FOLDER = '/home/agent/.codex/skills';

    public function key(): DriverKey
    {
        return DriverKey::fromString('codex');
    }

    public function label(): string
    {
        return 'Codex';
    }

    public function markUrl(): string
    {
        return '/images/drivers/codex.svg';
    }

    public function markTone(): MarkTone
    {
        return MarkTone::CurrentColor;
    }

    public function signInProtocols(): array
    {
        return [
            new CodexSignIn(),
            new CodexKeySignIn(),
        ];
    }

    public function name(): string
    {
        return 'journal-agent-codex';
    }

    public function dockerfile(): string
    {
        return __DIR__.'/resources/Dockerfile';
    }

    public function command(AgentRun $run): array
    {
        $exec = $run->continues ? [
            'codex',
            'exec',
            'resume',
            '--last',
        ] : [
            'codex',
            'exec',
        ];

        $boost = $this->boostSettings();

        return [
            ...$exec,
            '--model',
            $run->model,
            '--config',
            "model_reasoning_effort=\"{$run->effort}\"",
            '--dangerously-bypass-approvals-and-sandbox',
            '--skip-git-repo-check',
            ...$boost,
            $run->prompt,
        ];
    }

    public function credentialsFile(): string
    {
        return '/home/agent/.codex/'.self::CREDENTIALS_FILE;
    }

    public function skillsFolder(): string
    {
        return self::SKILLS_FOLDER;
    }

    /**
     * Whether its hooks report a skill it loaded: no recorded build of it reports a skill it read.
     */
    public function reportsSkillReads(): bool
    {
        return false;
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::Outgoing;
    }

    public function models(): array
    {
        return [
            'gpt-6-luna',
            'gpt-6.1-terra',
            'gpt-6.2-sol',
            'gpt-6.2-astra',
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
     * Qualified in the Codex agent image: its app server takes unattended turns one after another, under the
     * journal's managed hooks.
     */
    public function takesKeptTurns(): bool
    {
        return true;
    }

    public function protocolCommand(DriverContext $context): array
    {
        return [
            'codex',
            'app-server',
            '--stdio',
            '--config',
            "model_reasoning_effort=\"{$context->effort}\"",
            '--config',
            'model_reasoning_summary="detailed"',
            ...$this->boostSettings(),
        ];
    }

    public function open(DriverContext $context): array
    {
        return [
            DriverInput::json([
                'id' => 'initialize',
                'method' => 'initialize',
                'params' => ['clientInfo' => ['name' => 'journal', 'version' => '6']],
            ]),
            DriverInput::json(['method' => 'initialized']),
            $this->threadRequest($context),
        ];
    }

    public function prompt(string $prompt, DriverContext $context): DriverInput
    {
        return DriverInput::json([
            'id' => self::TURN_REQUEST,
            'method' => 'turn/start',
            'params' => ['threadId' => $context->resumeId, 'input' => [['type' => 'text', 'text' => $prompt]]],
        ]);
    }

    public function receive(string $line, DriverContext $context): array
    {
        $rpcLine = CodexRpcLine::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
        $thread = $rpcLine->threadOf(self::THREAD_REQUEST);
        $turn = $rpcLine->turnOf(self::TURN_REQUEST);
        $ended = $rpcLine->endedTurn();
        $summary = $rpcLine->summaryText();

        return match (true) {
            $thread->isDefined() => [new DriverFrame(DriverFrameType::Ready, $thread->get()->id)],
            $turn->isDefined() => [new DriverFrame(DriverFrameType::PromptAccepted, $turn->get()->id)],
            $summary->isDefined() => [new DriverFrame(DriverFrameType::Thinking, $summary->get())],
            $ended->isDefined() && $ended->get()->isCompleted() => [new DriverFrame(DriverFrameType::Completed)],
            $ended->isDefined() => [new DriverFrame(DriverFrameType::Failed, $ended->get()->status)],
            default => [],
        };
    }

    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput
    {
        return DriverInput::json([
            'id' => 'interrupt',
            'method' => 'turn/interrupt',
            'params' => ['threadId' => $context->resumeId, 'turnId' => $providerTurnId],
        ]);
    }

    /**
     * The request that resumes the thread an earlier generation ran, or opens the first.
     */
    private function threadRequest(DriverContext $context): DriverInput
    {
        $method = $context->isResumed ? 'thread/resume' : 'thread/start';
        $resumed = $context->isResumed ? ['threadId' => $context->resumeId] : [];

        return DriverInput::json([
            'id' => self::THREAD_REQUEST,
            'method' => $method,
            'params' => [...$resumed, 'model' => $context->model, ...self::UNGUARDED],
        ]);
    }

    /**
     * @return list<string>
     */
    private function boostSettings(): array
    {
        if (! BoostDocumentationServer::isAvailable()) {
            return [];
        }

        $url = AgentContainerService::JOURNAL_URL.BoostDocumentationServer::PATH;
        $server = 'mcp_servers.'.BoostDocumentationServer::SERVER_NAME;

        return [
            '--config',
            "{$server}.url=\"{$url}\"",
            '--config',
            $server.'.bearer_token_env_var="JOURNAL_TOKEN"',
        ];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Support\Drivers;

use App\Agents\Models\AgentSession;
use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;
use App\Drivers\Dtos\AgentRun;
use App\Drivers\Dtos\DriverContext;
use App\Drivers\Dtos\DriverInput;
use App\Drivers\Enums\MarkTone;
use App\Drivers\Enums\SignInCodeDirection;
use App\Drivers\Enums\WorkAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\SessionTurnResource;
use PhpOption\Option;

/**
 * Claude Code as it will be once its stream is qualified: the real Claude driver in every way, except that it takes
 * kept turns, so a test can run the driver owner against a recorded Claude Code.
 */
final readonly class KeptClaudeDriver implements DriverProtocol
{
    public function __construct(private ClaudeDriver $claude) {}

    public function takesKeptTurns(): bool
    {
        return true;
    }

    public function protocolCommand(DriverContext $context): array
    {
        return $this->claude->protocolCommand($context);
    }

    public function open(DriverContext $context): array
    {
        return $this->claude->open($context);
    }

    public function prompt(string $prompt, DriverContext $context): DriverInput
    {
        return $this->claude->prompt($prompt, $context);
    }

    public function receive(string $line, DriverContext $context): array
    {
        return $this->claude->receive($line, $context);
    }

    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput
    {
        return $this->claude->interrupt($context, $providerTurnId);
    }

    public function command(AgentRun $run): array
    {
        return $this->claude->command($run);
    }

    public function credentialsFile(): string
    {
        return $this->claude->credentialsFile();
    }

    public function skillsFolder(): string
    {
        return $this->claude->skillsFolder();
    }

    public function key(): DriverKey
    {
        return $this->claude->key();
    }

    public function label(): string
    {
        return $this->claude->label();
    }

    public function markUrl(): string
    {
        return $this->claude->markUrl();
    }

    public function markTone(): MarkTone
    {
        return $this->claude->markTone();
    }

    public function signInProtocols(): array
    {
        return $this->claude->signInProtocols();
    }

    public function signInCode(): SignInCodeDirection
    {
        return $this->claude->signInCode();
    }

    public function models(): array
    {
        return $this->claude->models();
    }

    public function efforts(): array
    {
        return $this->claude->efforts();
    }

    public function assertOffersModel(string $model): void
    {
        $this->claude->assertOffersModel($model);
    }

    public function assertOffersEffort(string $effort): void
    {
        $this->claude->assertOffersEffort($effort);
    }

    public function defaultEffort(): string
    {
        return $this->claude->defaultEffort();
    }

    public function reportsSkillReads(): bool
    {
        return $this->claude->reportsSkillReads();
    }

    public function assertStartableByJournal(): void
    {
        $this->claude->assertStartableByJournal();
    }

    public function assertChangeableByJournal(): void
    {
        $this->claude->assertChangeableByJournal();
    }

    public function workAdmission(): WorkAdmission
    {
        return $this->claude->workAdmission();
    }

    public function start(AgentSession $session, SessionTurn $turn): string
    {
        return $this->claude->start($session, $turn);
    }

    public function exitOf(SessionTurnResource $turn): Option
    {
        return $this->claude->exitOf($turn);
    }

    public function stop(AgentSession $session): void
    {
        $this->claude->stop($session);
    }

    public function endRun(SessionTurnResource $turn): void
    {
        $this->claude->endRun($turn);
    }

    public function name(): string
    {
        return $this->claude->name();
    }

    public function dockerfile(): string
    {
        return $this->claude->dockerfile();
    }

    public function dockerfileName(): string
    {
        return $this->claude->dockerfileName();
    }

    public function contextFolder(): string
    {
        return $this->claude->contextFolder();
    }
}

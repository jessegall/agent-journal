<?php

declare(strict_types=1);

namespace App\Drivers\Kept;

use App\Agents\Models\AgentSession;
use App\Drivers\Contracts\ContainerDriver;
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
 * A driver that keeps its provider running between turns: the container driver it runs as in every way, under a key
 * of its own beside that driver, signed in with that driver's accounts.
 */
abstract readonly class KeptDriver implements ContainerDriver, DriverProtocol
{
    public function takesKeptTurns(): bool
    {
        return true;
    }

    public function accountsDriver(): DriverKey
    {
        return $this->containerDriver()->key();
    }

    public function protocolCommand(DriverContext $context): array
    {
        return $this->containerDriver()->protocolCommand($context);
    }

    public function open(DriverContext $context): array
    {
        return $this->containerDriver()->open($context);
    }

    public function prompt(string $prompt, DriverContext $context): DriverInput
    {
        return $this->containerDriver()->prompt($prompt, $context);
    }

    public function receive(string $line, DriverContext $context): array
    {
        return $this->containerDriver()->receive($line, $context);
    }

    public function interrupt(DriverContext $context, string $providerTurnId): DriverInput
    {
        return $this->containerDriver()->interrupt($context, $providerTurnId);
    }

    public function command(AgentRun $run): array
    {
        return $this->containerDriver()->command($run);
    }

    public function credentialsFile(): string
    {
        return $this->containerDriver()->credentialsFile();
    }

    public function skillsFolder(): string
    {
        return $this->containerDriver()->skillsFolder();
    }

    public function markUrl(): string
    {
        return $this->containerDriver()->markUrl();
    }

    public function markTone(): MarkTone
    {
        return $this->containerDriver()->markTone();
    }

    public function signInProtocols(): array
    {
        return $this->containerDriver()->signInProtocols();
    }

    public function signInCode(): SignInCodeDirection
    {
        return $this->containerDriver()->signInCode();
    }

    public function models(): array
    {
        return $this->containerDriver()->models();
    }

    public function efforts(): array
    {
        return $this->containerDriver()->efforts();
    }

    public function assertOffersModel(string $model): void
    {
        $this->containerDriver()->assertOffersModel($model);
    }

    public function assertOffersEffort(string $effort): void
    {
        $this->containerDriver()->assertOffersEffort($effort);
    }

    public function defaultEffort(): string
    {
        return $this->containerDriver()->defaultEffort();
    }

    public function reportsSkillReads(): bool
    {
        return $this->containerDriver()->reportsSkillReads();
    }

    public function assertStartableByJournal(): void
    {
        $this->containerDriver()->assertStartableByJournal();
    }

    public function assertChangeableByJournal(): void
    {
        $this->containerDriver()->assertChangeableByJournal();
    }

    public function workAdmission(): WorkAdmission
    {
        return $this->containerDriver()->workAdmission();
    }

    public function start(AgentSession $session, SessionTurn $turn): string
    {
        return $this->containerDriver()->start($session, $turn);
    }

    public function exitOf(SessionTurnResource $turn): Option
    {
        return $this->containerDriver()->exitOf($turn);
    }

    public function stop(AgentSession $session): void
    {
        $this->containerDriver()->stop($session);
    }

    public function endRun(SessionTurnResource $turn): void
    {
        $this->containerDriver()->endRun($turn);
    }

    public function name(): string
    {
        return $this->containerDriver()->name();
    }

    public function dockerfile(): string
    {
        return $this->containerDriver()->dockerfile();
    }

    public function dockerfileName(): string
    {
        return $this->containerDriver()->dockerfileName();
    }

    public function contextFolder(): string
    {
        return $this->containerDriver()->contextFolder();
    }

    /**
     * The driver it runs as.
     */
    abstract protected function containerDriver(): ContainerDriver&DriverProtocol;
}

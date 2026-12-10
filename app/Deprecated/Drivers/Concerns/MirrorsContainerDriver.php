<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Concerns;

use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Drivers\Enums\MarkTone;
use App\Deprecated\Drivers\Enums\SignInCodeDirection;

/**
 * A terminal driver shows the name, mark, models and efforts of the container driver that runs the same tool; it signs
 * in on its host machine, so the journal offers no sign-in of its own.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements TerminalDriver
 *
 * @deprecated
 */
trait MirrorsContainerDriver
{
    public function label(): string
    {
        return $this->containerDriver()->label();
    }

    public function accountProvider(): string
    {
        return $this->containerDriver()->accountProvider();
    }

    public function markUrl(): string
    {
        return $this->containerDriver()->markUrl();
    }

    public function markTone(): MarkTone
    {
        return $this->containerDriver()->markTone();
    }

    /**
     * @return list<never>
     */
    public function signInProtocols(): array
    {
        return [];
    }

    public function signInCode(): SignInCodeDirection
    {
        return SignInCodeDirection::Outgoing;
    }

    /**
     * @return list<string>
     */
    public function models(): array
    {
        return $this->containerDriver()->models();
    }

    /**
     * @return list<string>
     */
    public function efforts(): array
    {
        return $this->containerDriver()->efforts();
    }

    public function defaultEffort(): string
    {
        return $this->containerDriver()->defaultEffort();
    }

    public function reportsSkillReads(): bool
    {
        return $this->containerDriver()->reportsSkillReads();
    }

    abstract private function containerDriver(): ContainerDriver;
}

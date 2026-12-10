<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Access\Contracts\AuthoritySource;
use App\Access\Dtos\StartProfileAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Contracts\JobPermissionReader as JobPermissionReaderContract;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Tools\JournalReadTool;
use App\Mcp\Tools\JournalTool;
use App\Support\CommandRegistry;

final readonly class JobPermissionReader implements JobPermissionReaderContract
{
    public function __construct(
        private CurrentActor $actors,
        private CommandRegistry $commands,
    ) {}

    public function allows(JournalTool $tool): bool
    {
        if ($this->isJournalReadTool($tool) || ! $this->actors->hasActor()) {
            return true;
        }

        return $this->allowsWrite($tool);
    }

    public function profileKey(): string
    {
        return $this->actors->startProfileAuthority()->map(
            fn (StartProfileAuthority $authority) => $authority->profileKey(),
        )->getOrElse(DiscoveryProfile::Agent->value);
    }

    private function allowsWrite(JournalTool $tool): bool
    {
        $authority = $this->actors->authority();

        if (! $this->isStartProfileAuthority($authority)) {
            return $authority->canRunApplicationCommands();
        }

        return $tool->writeDeclaration()->isDefined();
    }

    /** @phpstan-assert-if-true JournalReadTool $tool */
    private function isJournalReadTool(JournalTool $tool): bool
    {
        return $tool instanceof JournalReadTool;
    }

    /** @phpstan-assert-if-true StartProfileAuthority $authority */
    private function isStartProfileAuthority(AuthoritySource $authority): bool
    {
        return $authority instanceof StartProfileAuthority;
    }
}

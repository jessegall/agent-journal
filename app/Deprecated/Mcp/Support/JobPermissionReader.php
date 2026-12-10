<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\StartProfileAuthority;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Mcp\Contracts\JobPermissionReader as JobPermissionReaderContract;
use App\Deprecated\Mcp\Tools\JournalReadTool;
use App\Deprecated\Mcp\Tools\JournalTool;

/**
 * @deprecated
 */
final readonly class JobPermissionReader implements JobPermissionReaderContract
{
    public function __construct(
        private CurrentActor $actors,
    ) {}

    public function allows(JournalTool $tool): bool
    {
        if ($this->isJournalReadTool($tool) || ! $this->actors->hasActor()) {
            return true;
        }

        return $this->allowsWrite($tool);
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

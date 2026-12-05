<?php

declare(strict_types=1);

namespace Domain\Problems\Contracts;

/** What the Problems console needs from an installed handoff destination. */
interface ProblemHandoff
{
    public function isAvailable(): bool;

    public function assertAvailable(): void;

    public function authorizedUrl(string $inboxId): string;
}

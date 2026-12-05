<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

/** An installed destination for asking an agent for help in an inbox. */
interface ProblemHandoff
{
    public function isAvailable(): bool;

    public function assertAvailable(): void;

    public function authorizedUrl(string $inboxId): string;
}

<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReconcileSubagents;

use App\Agents\SubagentDrainService;
use App\Bus\Contracts\CommandHandler;

final readonly class ReconcileSubagentsHandler implements CommandHandler
{
    public function __construct(private SubagentDrainService $drain) {}

    public function handle(ReconcileSubagentsCommand $command): int
    {
        return $this->drain->sweep();
    }
}

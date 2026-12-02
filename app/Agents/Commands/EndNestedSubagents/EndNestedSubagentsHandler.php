<?php

declare(strict_types=1);

namespace App\Agents\Commands\EndNestedSubagents;

use App\Agents\SubagentDrainService;
use App\Agents\Values\SubagentOutcome;
use App\Bus\Contracts\CommandHandler;

final readonly class EndNestedSubagentsHandler implements CommandHandler
{
    private const string REASON = 'the job it was delegated under ended';

    public function __construct(private SubagentDrainService $drain) {}

    public function handle(EndNestedSubagentsCommand $command): int
    {
        return $this->drain->endNestedIn($command->jobId, SubagentOutcome::cancelled(self::REASON));
    }
}

<?php

declare(strict_types=1);

namespace App\Agents\Commands\SubmitSubagentReport;

use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\SubagentReportService;
use App\Bus\Contracts\CommandHandler;

final readonly class SubmitSubagentReportHandler implements CommandHandler
{
    public function __construct(private SubagentReportService $reports) {}

    /**
     * @throws SubagentMessageRefused
     * @throws SubagentJobClosed
     */
    public function handle(SubmitSubagentReportCommand $command): string
    {
        return $this->reports->report($command->dispatchedBy(), $command->jobId, $command->body);
    }
}

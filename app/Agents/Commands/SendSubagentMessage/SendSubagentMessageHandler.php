<?php

declare(strict_types=1);

namespace App\Agents\Commands\SendSubagentMessage;

use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\SubagentReportService;
use App\Bus\Contracts\CommandHandler;

final readonly class SendSubagentMessageHandler implements CommandHandler
{
    public function __construct(private SubagentReportService $messages) {}

    /**
     * @throws SubagentMessageRefused when the caller did not delegate the job from this session
     * @throws SubagentJobClosed when the job already ended
     */
    public function handle(SendSubagentMessageCommand $command): string
    {
        return $this->messages->clarify($command->dispatchedBy(), $command->jobId, $command->body);
    }
}

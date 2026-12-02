<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopSubagent;

use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\SubagentDrainService;
use App\Agents\Values\SubagentOutcome;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\SubagentJob;

final readonly class StopSubagentHandler implements CommandHandler
{
    public function __construct(private SubagentDrainService $drain) {}

    /**
     * @throws SubagentMessageRefused when the job is not one the caller delegated
     */
    public function handle(StopSubagentCommand $command): string
    {
        $job = SubagentJob::findWithId($command->jobId);

        if ($job->parent_agent_id !== $command->dispatchedBy()->id) {
            throw SubagentMessageRefused::notYourJob($job->id);
        }

        return $this->drain->end($job, SubagentOutcome::cancelled('Its parent stopped it.'))->value;
    }
}

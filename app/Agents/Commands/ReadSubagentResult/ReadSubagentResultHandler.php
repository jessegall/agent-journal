<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReadSubagentResult;

use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Models\SubagentJob;
use App\Agents\Models\SubagentOrigin;
use App\Agents\Resources\SubagentResultData;
use App\Bus\Contracts\CommandHandler;
use Carbon\CarbonImmutable;

final readonly class ReadSubagentResultHandler implements CommandHandler
{
    /**
     * An ended result is read: the job is acknowledged and its outcome counts as delivered to the parent.
     *
     * @throws SubagentMessageRefused when the job is not one the caller delegated
     */
    public function handle(ReadSubagentResultCommand $command): SubagentResultData
    {
        $job = SubagentJob::findLockedForUpdate($command->jobId);

        if ($job->parent_agent_id !== $command->dispatchedBy()->id) {
            throw SubagentMessageRefused::notYourJob($job->id);
        }

        $outcome = $job->outcome;

        if ($outcome === null) {
            return SubagentResultData::pending($job->id);
        }

        $job->acknowledge(CarbonImmutable::now());

        foreach (SubagentOrigin::findLockedWithKeys([SubagentOriginType::Outcome->keyFor($job->id)]) as $origin) {
            $origin->markDelivered();
        }

        return SubagentResultData::ended($job, $outcome);
    }
}

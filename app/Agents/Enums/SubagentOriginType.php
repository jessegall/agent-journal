<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What an origin sends an agent about its delegated job.
 */
enum SubagentOriginType: string
{
    case Brief = 'brief';
    case Clarification = 'clarification';
    case Outcome = 'outcome';
    case Release = 'release';

    /**
     * The work key an origin of this type is kept under for the job, the same key its turn work carries.
     */
    public function keyFor(string $jobId): string
    {
        return "{$this->value}:{$jobId}";
    }

    /**
     * The work key of one message of the job, for an origin a job has many of, such as its clarifications.
     */
    public function keyForMessage(string $jobId, string $messageId): string
    {
        return "{$this->keyFor($jobId)}:{$messageId}";
    }
}

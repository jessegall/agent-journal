<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Models\SubagentJob;
use App\Messages\Models\Message;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A delegated job's result as its parent reads it: pending while the job is open, then how it ended with the report's
 * words, or the reason it ended without one.
 */
#[MapName(SnakeCaseMapper::class)]
final class SubagentResultData extends Data
{
    /**
     * The outcome a job still open answers.
     */
    public const string PENDING = 'pending';

    public function __construct(
        public readonly string $jobId,
        public readonly string $outcome,
        public readonly string|null $reportBody,
        public readonly string|null $reason,
    ) {}

    public static function pending(string $jobId): self
    {
        return self::from(['job_id' => $jobId, 'outcome' => self::PENDING, 'report_body' => null, 'reason' => null]);
    }

    public static function ended(SubagentJob $job, SubagentOutcomeType $outcome): self
    {
        return self::from([
            'job_id' => $job->id,
            'outcome' => $outcome->value,
            'report_body' => self::reportBody($job),
            'reason' => $job->reason,
        ]);
    }

    private static function reportBody(SubagentJob $job): string|null
    {
        if ($job->report_message_id === null) {
            return null;
        }

        return Message::resolveBody($job->report_message_id);
    }
}

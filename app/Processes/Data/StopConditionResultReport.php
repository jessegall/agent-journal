<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Sessions\Enums\StopConditionResultType;
use Spatie\LaravelData\Dto;

/**
 * What the host reports for one stop condition it ran: the condition and the definition it ran, how it ended, its
 * exit code or signal when the host knows them, a short summary and the raw output it kept. Times are ISO 8601
 * in UTC; an unknown exit code stays null, never a made-up zero.
 */
final class StopConditionResultReport extends Dto
{
    public const int SUMMARY_BYTES = 2048;

    public function __construct(
        public readonly string $conditionKey,
        public readonly string $definitionDigest,
        public readonly StopConditionResultType $status,
        public readonly string $startedAt,
        public readonly string|null $endedAt,
        public readonly int|null $exitCode,
        public readonly string|null $signal,
        public readonly string $summary,
        public readonly string|null $output,
        public readonly bool $isTruncated,
    ) {}

    /**
     * The fields that make two submissions the same, in a fixed order.
     *
     * @return list<string|int|bool|null>
     */
    public function digest(): array
    {
        return [
            $this->conditionKey,
            $this->definitionDigest,
            $this->status->value,
            $this->startedAt,
            $this->endedAt,
            $this->exitCode,
            $this->signal,
            $this->summary,
            $this->output,
            $this->isTruncated,
        ];
    }
}

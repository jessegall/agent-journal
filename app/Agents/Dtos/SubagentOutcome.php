<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Enums\SubagentOutcomeType;
use Spatie\LaravelData\Dto;

/**
 * The end of a delegated job as its parent reads it: how it ended, why when it did not report, and the report message
 * when the child sent one.
 */
final class SubagentOutcome extends Dto
{
    public function __construct(
        public readonly SubagentOutcomeType $type,
        public readonly string|null $reason,
        public readonly string|null $reportMessageId,
    ) {}

    public static function reported(string $messageId): self
    {
        return new self(SubagentOutcomeType::Reported, null, $messageId);
    }

    public static function failed(string $reason): self
    {
        return new self(SubagentOutcomeType::Failed, $reason, null);
    }

    public static function cancelled(string $reason): self
    {
        return new self(SubagentOutcomeType::Cancelled, $reason, null);
    }

    public static function timedOut(): self
    {
        return new self(SubagentOutcomeType::TimedOut, 'Its deadline passed before it reported.', null);
    }
}

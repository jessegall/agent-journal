<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Agents\Enums\SubagentOutcomeType;

/**
 * The end of a delegated job as its parent reads it: how it ended, why when it did not report, and the report message
 * when the child sent one.
 */
final readonly class SubagentOutcome
{
    public function __construct(
        public SubagentOutcomeType $type,
        public string|null $reason,
        public string|null $reportMessageId,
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

<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Run;

use App\Deprecated\Processes\Enums\SegmentResultType;

/**
 * One segment's result as the journal answers it: receipted with its outcome and receipt, evidence only with neither,
 * or unavailable with the problems that keep it from a result.
 *
 * @deprecated
 */
final readonly class SegmentResult
{
    /**
     * @param  list<string>  $problems
     */
    private function __construct(
        public SegmentResultType $type,
        public string|null $outcome,
        public string|null $receiptId,
        public array $problems,
        public string|null $requestId = null,
    ) {}

    public static function recorded(string $outcome, string $receiptId): self
    {
        return new self(SegmentResultType::Recorded, $outcome, $receiptId, []);
    }

    public static function evidenceOnly(): self
    {
        return new self(SegmentResultType::EvidenceOnly, null, null, []);
    }

    /**
     * A test, check or build that ran with no reader of its output: the agent is told to add one.
     */
    public static function noReader(string $requestId): self
    {
        return new self(SegmentResultType::NoReader, null, null, [], $requestId);
    }

    /**
     * A segment whose reader has not given its result yet: the waiting agent may wait for it until the run's reader
     * deadline.
     */
    public function isReading(): bool
    {
        return $this->type === SegmentResultType::Reading;
    }

    public static function reading(): self
    {
        return new self(SegmentResultType::Reading, null, null, []);
    }

    /**
     * A segment whose output no reader reads, such as an echo: it has no result to state.
     */
    public static function unread(): self
    {
        return new self(SegmentResultType::Unread, null, null, []);
    }

    /**
     * @param  list<string>  $problems
     */
    public static function unavailable(array $problems): self
    {
        return new self(SegmentResultType::Unavailable, null, null, $problems);
    }

    /**
     * The result as one line for a user to read.
     */
    public function describe(): string
    {
        return match ($this->type) {
            SegmentResultType::Recorded => "result {$this->outcome}, receipt {$this->receiptId}",
            SegmentResultType::EvidenceOnly => 'evidence only',
            SegmentResultType::Unavailable => 'result unavailable: '.implode(', ', $this->problems),
            SegmentResultType::NoReader => "no reader reads this command's output: propose one for request {$this->requestId} "
                .'with shell_requests_propose_reader and prove it on this run with shell_requests_prove',
            SegmentResultType::Unread => '',
            SegmentResultType::Reading => 'its reader is still reading the output: its result reaches you when it is read',
        };
    }
}

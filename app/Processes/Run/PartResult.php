<?php

declare(strict_types=1);

namespace App\Processes\Run;

use App\Processes\Enums\PartResultType;

/**
 * One part's result as the journal answers it: receipted with its outcome and receipt, evidence only with neither,
 * or unavailable with the problems that keep it from a result.
 */
final readonly class PartResult
{
    /**
     * @param  list<string>  $problems
     */
    private function __construct(
        public PartResultType $type,
        public string|null $outcome,
        public string|null $receiptId,
        public array $problems,
        public string|null $requestId = null,
    ) {}

    public static function receipted(string $outcome, string $receiptId): self
    {
        return new self(PartResultType::Receipted, $outcome, $receiptId, []);
    }

    public static function evidenceOnly(): self
    {
        return new self(PartResultType::EvidenceOnly, null, null, []);
    }

    /**
     * A test, check or build that ran with no reader of its output: the agent is told to add one.
     */
    public static function noReader(string $requestId): self
    {
        return new self(PartResultType::NoReader, null, null, [], $requestId);
    }

    /**
     * A part whose reader has not given its result yet: the waiting agent may wait for it until the run's reader
     * deadline.
     */
    public function isReading(): bool
    {
        return $this->type === PartResultType::Reading;
    }

    public static function reading(): self
    {
        return new self(PartResultType::Reading, null, null, []);
    }

    /**
     * A part whose output no reader reads, such as an echo: it has no result to state.
     */
    public static function unread(): self
    {
        return new self(PartResultType::Unread, null, null, []);
    }

    /**
     * @param  list<string>  $problems
     */
    public static function unavailable(array $problems): self
    {
        return new self(PartResultType::Unavailable, null, null, $problems);
    }

    /**
     * @param  array{type: string, outcome: string|null, receipt_id: string|null, request_id: string|null, problems: list<string>}  $answer
     */
    public static function fromAnswer(array $answer): self
    {
        $partResultType = PartResultType::from($answer['type']);

        return new self(
            $partResultType,
            $answer['outcome'],
            $answer['receipt_id'],
            $answer['problems'],
            $answer['request_id'],
        );
    }

    /**
     * @return array{type: string, outcome: string|null, receipt_id: string|null, request_id: string|null, problems: list<string>}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'outcome' => $this->outcome,
            'receipt_id' => $this->receiptId,
            'request_id' => $this->requestId,
            'problems' => $this->problems,
        ];
    }

    /**
     * The result as one line for a user to read.
     */
    public function describe(): string
    {
        return match ($this->type) {
            PartResultType::Receipted => "result {$this->outcome}, receipt {$this->receiptId}",
            PartResultType::EvidenceOnly => 'evidence only',
            PartResultType::Unavailable => 'result unavailable: '.implode(', ', $this->problems),
            PartResultType::NoReader => "no reader reads this command's output: propose one for request {$this->requestId} "
                .'with command_requests_propose_reader and prove it on this run with command_requests_prove',
            PartResultType::Unread => '',
            PartResultType::Reading => 'its reader is still reading the output: its result reaches you when it is read',
        };
    }
}

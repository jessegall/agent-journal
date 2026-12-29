<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Support\PrintedText;
use Domain\Automation\Enums\CheckStatus;

/**
 * What the most recent attempt to run a check found.
 */
final class CheckResultData extends JournalData
{
    /**
     * How many of the last characters a command printed are kept.
     */
    public const int OUTPUT_LIMIT = 4_000;

    /**
     * @param  CheckStatus  $status
     * @param  string  $output
     * @param  string  $reason
     * @param  Option<int>  $exitCode  none for a command that did not end by itself
     */
    public function __construct(
        public readonly CheckStatus $status,
        public readonly string $output = '',
        public readonly string $reason = '',
        public readonly Option $exitCode = new None(),
    ) {}

    /**
     * Why it ended this way: the reason and the exit code, as far as they are known.
     */
    public function ending(): string
    {
        $code = $this->exitCode
            ->map(static fn (int $code): string => __('automation.check.reason.exit_code', ['code' => $code]))
            ->getOrElse('');

        return implode(' · ', array_filter([$this->reason, $code]));
    }

    /**
     * What the command printed, closed with how it ended, so that a silent failure says something too.
     */
    public function report(): string
    {
        return implode("\n", array_filter([rtrim($this->output), $this->ending()]));
    }

    /**
     * Classifies a shell exit and keeps only the last 4,000 characters printed.
     */
    public static function exited(int $code, string $output): self
    {
        $status = match ($code) {
            0 => CheckStatus::Passing,
            126, 127 => CheckStatus::CouldNotRun,
            default => CheckStatus::Failing,
        };

        $reason = match ($code) {
            126 => __('automation.check.reason.not_executable'),
            127 => __('automation.check.reason.command_missing'),
            default => '',
        };

        return new self($status, self::tail($output), $reason, new Some($code));
    }

    /**
     * A check whose running time ended.
     */
    public static function timedOut(string $output): self
    {
        return new self(CheckStatus::Failing, self::tail($output), __('automation.check.reason.timed_out'));
    }

    /**
     * A result that says only how far the check is.
     */
    public static function fromCheckStatus(CheckStatus $status): self
    {
        return new self($status);
    }

    /**
     * Another caller has already requested this command in the same target.
     */
    public static function alreadyRunning(): self
    {
        return new self(CheckStatus::Running, reason: __('automation.check.reason.already_running'));
    }

    /**
     * The result without what the command printed.
     */
    public function withoutOutput(): self
    {
        return new self($this->status, reason: $this->reason, exitCode: $this->exitCode);
    }

    /**
     * Keeps the output of the last finished execution beside the current status.
     */
    public function withOutput(string $output): self
    {
        return new self($this->status, $output, $this->reason, $this->exitCode);
    }

    /**
     * The tail of well-formed output that can be stored in JSON and PostgreSQL.
     */
    private static function tail(string $output): string
    {
        return mb_substr(PrintedText::clean($output), -self::OUTPUT_LIMIT, null, 'UTF-8');
    }
}

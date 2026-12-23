<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Domain\Automation\Enums\CheckStatus;

/** What the most recent attempt to run a check found. */
final class CheckResultData extends JournalData
{
    public function __construct(
        public readonly CheckStatus $status,
        public readonly string $output = '',
        public readonly string $reason = '',
    ) {}

    /** Classifies a shell exit and keeps only the last 4,000 characters printed. */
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

        return new self($status, self::tail($output), $reason);
    }

    /** A check whose running time ended. */
    public static function timedOut(string $output): self
    {
        return new self(CheckStatus::Failing, self::tail($output), __('automation.check.reason.timed_out'));
    }

    /** The tail of well-formed output that can be stored in JSON and PostgreSQL. */
    private static function tail(string $output): string
    {
        $clean = str_replace("\0", '', mb_scrub($output, 'UTF-8'));

        return mb_substr($clean, -4000, null, 'UTF-8');
    }
}

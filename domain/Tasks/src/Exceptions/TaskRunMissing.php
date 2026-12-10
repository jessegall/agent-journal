<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A task has no run of that number.
 *
 * @deprecated
 */
final class TaskRunMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * @use ThrowsLater<TaskRunMissing>
     */
    use ThrowsLater;

    public static function forRun(int $taskNumber, int $runNumber): self
    {
        return new self("Task {$taskNumber} has no run {$runNumber}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}

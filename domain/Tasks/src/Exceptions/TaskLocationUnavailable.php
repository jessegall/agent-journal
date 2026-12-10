<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A brief excerpt a search pointed at that is no longer there: the brief changed since, or the excerpt id is not
 * one the search issued. It answers like a record that is unavailable, with no fallback to the summary.
 *
 * @deprecated
 */
final class TaskLocationUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function make(): self
    {
        return new self('That passage of the task is no longer available; search again.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A finish or block naming a run that is not the caller's current run of the task.
 *
 * @deprecated
 */
final class TaskRunOfAnotherActor extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forRun(int $taskNumber, int $runNumber): self
    {
        return new self(
            sprintf(
                'Run %s of task %s is not your current run; read the task and send its current run number.',
                $runNumber,
                $taskNumber,
            ),
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }

    protected function status(): int
    {
        return Response::HTTP_CONFLICT;
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use App\Engine\Sessions\Dto\RunOrigin;
use RuntimeException;

/**
 * The driver ended in the middle of a turn, without saying how the turn ended.
 */
final class TurnBrokenOff extends RuntimeException
{
    /**
     * @param  RunOrigin  $origin  the run the turn worked in
     */
    private function __construct(public readonly RunOrigin $origin)
    {
        parent::__construct("The driver of run {$origin->runId} ended in the middle of its turn.");
    }

    /**
     * The failure in this run.
     */
    public static function inRun(RunOrigin $origin): self
    {
        return new self($origin);
    }
}

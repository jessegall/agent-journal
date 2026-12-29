<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Exceptions;

use App\Engine\Sessions\Dto\RunOrigin;
use RuntimeException;
use Throwable;

/**
 * The driver ended in the middle of a turn, without saying how the turn ended.
 */
final class TurnBrokenOff extends RuntimeException
{
    /**
     * @param  RunOrigin  $origin  the run the turn worked in
     * @param  Throwable|null  $error  what ended the turn, when the driver did not just go away
     */
    private function __construct(public readonly RunOrigin $origin, Throwable|null $error = null)
    {
        parent::__construct(__('core.engine.sessions.turn_broken_off', ['run_id' => $origin->runId]), previous: $error);
    }

    /**
     * The failure in this run.
     */
    public static function inRun(RunOrigin $origin): self
    {
        return new self($origin);
    }

    /**
     * The failure in this run by the error that ended its turn.
     */
    public static function by(RunOrigin $origin, Throwable $error): self
    {
        return new self($origin, $error);
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Contracts;

use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\States\Data\StackTarget;
use Closure;
use PhpOption\Option;

/**
 * Whether the engine, acting in this operation, was granted the stack it is about to change; the engine supplies it.
 *
 * @deprecated
 */
interface EngineTargetAccess
{
    /**
     * @return Option<FrameGrant>
     */
    public function frameGrantFor(Actor $actor): Option;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinFrameGrant(FrameGrant $grant, Closure $work): mixed;

    /**
     * Refuses a target the engine's current grant does not cover.
     */
    public function assertTargetGranted(StackTarget $target): void;
}

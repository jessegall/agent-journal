<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Closure;
use DateTimeImmutable;
use Generator;
use Spatie\LaravelData\Data;

/**
 * @method Generator<int, object, mixed, mixed> run(Data $input)
 */
abstract class Routine
{
    /**
     * @param  Closure(): bool  $ready
     */
    final public static function await(Closure $ready, string $condition, Data $subject): Await
    {
        return new Await($condition, $subject, $ready);
    }

    /**
     * A step that waits this many seconds.
     */
    final public static function timer(int $seconds): Timer
    {
        return new Timer($seconds);
    }

    /**
     * A step that waits until this moment.
     */
    final public static function until(DateTimeImmutable $at): Until
    {
        return new Until($at);
    }

    /**
     * A wait that gives up at this moment.
     */
    final public static function timeoutAt(DateTimeImmutable $deadlineAt, Await $request): TimeoutAt
    {
        return new TimeoutAt($deadlineAt, $request);
    }

    /**
     * A step or wait that gives up after this many seconds.
     */
    final public static function timeout(int $seconds, object $request): Timeout
    {
        $step = $request instanceof Await ? $request : new Action($request);

        return new Timeout($seconds, $step);
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Bus\UnrecordedMessages;
use Closure;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Singleton;

/**
 * Follows each command, event and job on its way, so a recording can say which led to which.
 */
#[Singleton]
#[Bind(UnrecordedMessages::class)]
interface MessageRecorder
{
    /**
     * Notes that the command that runs now collected the message, which is sent after its commit.
     */
    public function collected(BusMessage $message): void;

    /**
     * Does the work of the message, with everything raised in it as its consequence.
     *
     * @template TResult
     *
     * @param  BusMessage  $message
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(BusMessage $message, Closure $work): mixed;

    /**
     * Does the work of a command in the transaction of another, with which it may be done again.
     *
     * @template TResult
     *
     * @param  Command<*>  $command
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function duringPart(Command $command, Closure $work): mixed;

    /**
     * Notes that the command that runs now met another one, and is done again from the beginning.
     */
    public function doneAgain(): void;
}

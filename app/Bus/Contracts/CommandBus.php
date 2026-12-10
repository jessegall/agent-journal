<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Exceptions\CommandNotRegistered;
use PhpOption\Option;

/**
 * Runs a command through the middleware and its handler, and gives back the handler's result as an Option: Some of a
 * value, None for a handler that returns nothing; a listener that fails after the commit never reaches the caller.
 *
 * @deprecated
 */
interface CommandBus
{
    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     *
     * @throws CommandNotRegistered
     * @throws CommandRefusal
     */
    public function run(Command $command): Option;
}

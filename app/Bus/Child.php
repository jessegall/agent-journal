<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command as CommandContract;
use Generator;
use PhpOption\Option;

/**
 * Runs a child command from a composing handler and gives back its result typed by the command:
 * $id = yield from Child::result(new StartAgentCommand($start)).
 */
final class Child
{
    /**
     * @template TResult
     * @template TCommand of CommandContract<TResult>
     *
     * @param  TCommand  $command
     * @return Generator<int, TCommand, mixed, Option<TResult>>
     */
    public static function run(CommandContract $command): Generator
    {
        /**
         * @var Option<TResult> $result the bus gives back every child's result as an Option of its command's result
         */

        $result = yield $command;

        return $result;
    }

    /**
     * Runs a child command and gives back its result itself, for a child that always has one:
     * $id = yield from Child::result(new StartAgentCommand($start)).
     *
     * @template TResult
     * @template TCommand of CommandContract<TResult>
     *
     * @param  TCommand  $command
     * @return Generator<int, TCommand, mixed, TResult>
     */
    public static function result(CommandContract $command): Generator
    {
        return (yield from self::run($command))->get();
    }
}

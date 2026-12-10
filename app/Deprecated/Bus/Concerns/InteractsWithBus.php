<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Concerns;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\States\Contracts\Events\Event;
use Generator;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\Option;

/**
 * What a command handler, a listener or a state yields to the bus beside its own commands and facts: work that runs
 * once the transaction commits, and a child command whose result it reads.
 *
 * @deprecated
 */
trait InteractsWithBus
{
    /**
     * The fact, command or job, to run once the transaction that yields it commits.
     *
     * @param  Event|Command<mixed>|ShouldQueue  $effect
     */
    protected function afterCommit(Event|Command|ShouldQueue $effect): AfterCommit
    {
        return new AfterCommit($effect);
    }

    /**
     * Runs a child command and gives back its result as an option, none when its handler answers nothing:
     * $agent = yield from $this->child(new StartAgentCommand($start)).
     *
     * @template TResult
     * @template TCommand of Command<TResult>
     *
     * @param  TCommand  $command
     * @return Generator<int, TCommand, mixed, Option<TResult>>
     */
    protected function child(Command $command): Generator
    {
        /**
         * @var Option<TResult> $result the bus gives back every child's result as an Option of its command's result
         */

        $result = yield $command;

        return $result;
    }

    /**
     * Runs a child command and gives back its result itself, for a child that always has one:
     * $agent = yield from $this->childResult(new StartAgentCommand($start)).
     *
     * @template TResult
     * @template TCommand of Command<TResult>
     *
     * @param  TCommand  $command
     * @return Generator<int, TCommand, mixed, TResult>
     */
    protected function childResult(Command $command): Generator
    {
        $result = yield from $this->child($command);

        return $result->get();
    }
}

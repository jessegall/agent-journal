<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use PhpOption\Option;
use App\Deprecated\Bus\Contracts\Command;

/**
 * Runs a command as the journal itself, under the named work, for work no actor asked for, such as a listener's own
 * command after a fact committed.
 *
 * @deprecated
 */
interface JournalCommandDispatcher
{
    /**
     * Runs the command as the journal itself, under the authority of the named work: the grants given to that work's
     * name decide what its children may do.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function run(string $work, Command $command): Option;
}

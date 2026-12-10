<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Exceptions\ConsoleOwnerMissing;
use PhpOption\Option;

/**
 * Runs a command on the bus as the journal's configured owner, for a console command that changes what only the
 * owner may change.
 *
 * @deprecated
 */
interface OwnerCommandDispatcher
{
    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     *
     * @throws ConsoleOwnerMissing
     */
    public function run(Command $command): Option;
}

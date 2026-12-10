<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\Dtos\GuardedReply;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use Closure;
use App\Deprecated\Bus\Contracts\Command;

/**
 * Runs an application command only if its origin remains eligible under the command transaction's locks.
 *
 * @deprecated
 */
interface GuardedCommandBus
{
    /**
     * Runs the command under its origin check and answers the check's status with the value the command returned.
     *
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $validation
     */
    public function guardedReply(Command $command, Closure $validation): GuardedReply;

    /**
     * @param  Command<mixed>  $command
     * @param  Closure(): CommandOriginStatus  $validation
     */
    public function runGuarded(Command $command, Closure $validation): CommandOriginStatus;
}

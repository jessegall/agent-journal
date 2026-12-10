<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Dtos\GuardedReply;
use App\States\Engine\Enums\CommandOriginStatus;
use Closure;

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

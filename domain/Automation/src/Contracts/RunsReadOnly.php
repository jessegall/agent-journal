<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CheckResultData;

/**
 * A check runner that can run a command so that it changes nothing in the folder.
 */
interface RunsReadOnly extends CheckRunner
{
    /**
     * Whether the folder of the target can be given to a command read only.
     */
    public function canRunReadOnly(RecordReference $target): bool;

    /**
     * The result of running the command on the folder, which it can only read.
     */
    public function runReadOnly(Actor $actor, RecordReference $target, string $command): CheckResultData;
}

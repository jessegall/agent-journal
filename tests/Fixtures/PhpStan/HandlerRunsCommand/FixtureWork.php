<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;

/**
 * A service a handler is given by its contract, like MessageWork.
 */
interface FixtureWork
{
    public function assign(Command $child): mixed;
}

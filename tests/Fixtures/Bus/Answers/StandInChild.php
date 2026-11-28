<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Answers;

use App\Bus\Contracts\ChildOperation;
use Closure;

/**
 * A child command of a unit test: running it calls the test's closure, which answers the reply or throws.
 */
final readonly class StandInChild implements ChildOperation
{
    /**
     * @param  Closure(): mixed  $run
     */
    public function __construct(private Closure $run) {}

    public function execute(): mixed
    {
        return ($this->run)();
    }
}

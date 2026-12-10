<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\ChildOperation;
use Closure;

/**
 * A command a hook answered with, kept for the walk's answer instead of run at once.
 *
 * @deprecated
 */
final readonly class KeptChild implements ChildOperation
{
    /**
     * @param  Closure(): null  $keep
     */
    public function __construct(private Closure $keep) {}

    public function execute(): mixed
    {
        return ($this->keep)();
    }
}

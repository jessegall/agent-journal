<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

/**
 * One offer to a receiver, to be taken at the revision that made it.
 */
final readonly class Signal
{
    public function __construct(public WaitingWork $work) {}
}

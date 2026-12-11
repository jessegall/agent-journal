<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use Generator;

/**
 * The steps of a handler whose commands run in its own transaction: each yielded command runs at once and its result
 * is sent back to the steps, so a failure in any of them undoes them all.
 */
final readonly class AtomicCommandBatch
{
    /**
     * @param  Generator<int, BusMessage, mixed, mixed>  $steps
     */
    public function __construct(public Generator $steps) {}
}

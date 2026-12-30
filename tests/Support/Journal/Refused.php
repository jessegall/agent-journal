<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use Throwable;

/**
 * A step the journal refuses: it throws this, and raises nothing.
 */
final readonly class Refused implements Happening
{
    /**
     * @param  mixed  $happening
     * @param  class-string<Throwable>  $exception
     */
    public function __construct(public mixed $happening, public string $exception) {}
}

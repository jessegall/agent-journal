<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

/**
 * A hand run of a command or hand publication of a fact a handler reaches: the call, where it is written, and the
 * methods from the handler to it.
 */
final readonly class HandlerRefusedReach
{
    /**
     * @param  list<string>  $chain
     */
    public function __construct(
        public string $call,
        public string $file,
        public int $line,
        public array $chain,
    ) {}
}

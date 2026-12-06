<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Closure;
use Generator;

final readonly class Flow
{
    /**
     * @param  non-empty-list<class-string|self>  $body
     */
    private function __construct(public array $body, public Closure $repeat) {}

    /**
     * @param  non-empty-list<class-string|self>  $body
     */
    public static function repeatWhile(array $body, Closure $repeat): self
    {
        return new self($body, $repeat);
    }

    /**
     * @return Generator<int, mixed, mixed, mixed>
     */
    public function run(PipeSequence $sequence, mixed $input): Generator
    {
        $carried = $input;

        do {
            $carried = yield from $sequence->carry($this->body, $carried);
        } while (($this->repeat)($carried));

        return $carried;
    }
}

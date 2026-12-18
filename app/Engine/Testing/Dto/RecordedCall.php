<?php

declare(strict_types=1);

namespace App\Engine\Testing\Dto;

use App\Engine\Data\JournalDto;

/**
 * One call of a program in a recording, with the answer the program gave.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $calls)
 */
final class RecordedCall extends JournalDto
{
    /**
     * @param  list<string>  $arguments
     * @param  string  $output
     * @param  string  $error
     * @param  int  $exit
     * @param  bool  $serves  whether the journal answers on its port after the call
     * @param  bool  $stops  whether the journal no longer answers on its port after the call
     */
    public function __construct(
        public readonly array $arguments,
        public readonly string $output,
        public readonly string $error,
        public readonly int $exit,
        public readonly bool $serves = false,
        public readonly bool $stops = false,
    ) {}

    /**
     * Whether the recording holds this answer for the call, written as on a command line.
     */
    public function isOf(string $call): bool
    {
        return implode(' ', $this->arguments) === $call;
    }

    /**
     * The same answer given to another call.
     */
    public function withArguments(string $call): self
    {
        return clone ($this, ['arguments' => explode(' ', $call)]);
    }
}

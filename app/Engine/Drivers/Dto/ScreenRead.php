<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One read of a program's terminal: whether the program still runs, and what it painted within the read.
 */
final class ScreenRead extends JournalDto
{
    /**
     * @param  bool  $isOpen  whether the program still runs
     * @param  Option<string>  $painted  the bytes it painted; none when it painted nothing
     */
    public function __construct(
        public readonly bool $isOpen,
        public readonly Option $painted = new None(),
    ) {}

    /**
     * What a running program painted within the read, which may be nothing.
     */
    public static function painted(string $bytes): self
    {
        return new self(true, Option::fromValue($bytes));
    }

    /**
     * The read of a running program that painted nothing.
     */
    public static function quiet(): self
    {
        return new self(true);
    }

    /**
     * The read of a program that has exited.
     */
    public static function closed(): self
    {
        return new self(false);
    }

    /**
     * Whether the program exited or painted nothing.
     */
    public function isQuiet(): bool
    {
        return ! $this->isOpen || $this->painted->isEmpty();
    }
}

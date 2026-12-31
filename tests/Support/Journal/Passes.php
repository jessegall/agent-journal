<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

/**
 * Time passes before the next step.
 */
final readonly class Passes implements Happening
{
    private function __construct(public int $seconds) {}

    public static function seconds(int $seconds): self
    {
        return new self($seconds);
    }

    public static function minutes(int $minutes): self
    {
        return new self($minutes * 60);
    }

    public static function days(int $days): self
    {
        return new self($days * 86400);
    }
}

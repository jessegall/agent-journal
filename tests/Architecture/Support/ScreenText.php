<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One text a user reads, and where it is written.
 */
final readonly class ScreenText
{
    public function __construct(public string $text, public string $file, public int $line) {}

    /**
     * The line the reviewed list keeps: the text alone, so a text moved to another file stays reviewed.
     */
    public function reviewLine(): string
    {
        return $this->text;
    }
}

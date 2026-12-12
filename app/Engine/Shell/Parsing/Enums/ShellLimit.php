<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

/**
 * The most a shell line may hold before the journal stops reading it.
 */
enum ShellLimit: int
{
    case SourceBytes = 65_536;
    case Segments = 1_024;
    case Depth = 32;

    /**
     * Whether the count goes past this limit.
     */
    public function isPassedBy(int $count): bool
    {
        return $count > $this->value;
    }

    /**
     * The sentence that says the line went past this limit.
     */
    public function reason(): string
    {
        return match ($this) {
            self::SourceBytes => "The line is longer than {$this->value} bytes.",
            self::Segments => "The line holds more than {$this->value} segments.",
            self::Depth => "The line nests past a depth of {$this->value}.",
        };
    }
}

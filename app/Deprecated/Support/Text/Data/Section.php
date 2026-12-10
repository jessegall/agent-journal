<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Text\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of a text: its number in this text, its heading level and heading (none for the preamble), and its
 * first and last line.
 *
 * @deprecated
 */
#[TypeScript]
final class Section extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly int $level,
        public readonly string|null $heading,
        public readonly int $firstLine,
        public readonly int $lastLine,
    ) {}

    /**
     * The text before the first heading: section 1, with no heading of its own.
     */
    public static function preamble(int $lastLine): self
    {
        return new self(1, 0, null, 1, $lastLine);
    }

    /**
     * Whether the section's heading is this one, in any case; the preamble has none.
     */
    public function isNamed(string $heading): bool
    {
        $name = trim($heading);

        return $this->heading !== null && strcasecmp($this->heading, $name) === 0;
    }
}

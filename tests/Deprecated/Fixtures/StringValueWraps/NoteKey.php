<?php

declare(strict_types=1);

namespace Tests\Fixtures\StringValueWraps;

use App\Deprecated\Support\Values\Concerns\SerializesAsText;
use App\Deprecated\Support\Values\Contracts\StringValue;

/**
 * The key of a note: the string value the wrap fixture reads.
 */
final readonly class NoteKey implements StringValue
{
    use SerializesAsText;

    private function __construct(public string $key) {}

    public static function fromString(string $text): self
    {
        return new self($text);
    }

    public function __toString(): string
    {
        return $this->key;
    }
}

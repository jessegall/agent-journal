<?php

declare(strict_types=1);

namespace Tests\Fixtures\StringValueWraps;

/**
 * Wraps a property in its string value, which the wrap test finds, and makes one from plain text, which it does not.
 */
final readonly class NoteKeyWrap
{
    public function __construct(public string $key) {}

    public function wrapped(): NoteKey
    {
        return NoteKey::fromString($this->key);
    }

    public function fromText(string $text): NoteKey
    {
        return NoteKey::fromString($text);
    }
}

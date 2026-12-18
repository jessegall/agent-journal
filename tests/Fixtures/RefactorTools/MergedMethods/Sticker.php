<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergedMethods;

/**
 * A sticker, whose maker has the name of the one that goes.
 */
final class Sticker
{
    private function __construct(public readonly string $text) {}

    /**
     * The sticker of the text.
     */
    public static function ofText(string $text): self
    {
        return new self($text);
    }
}

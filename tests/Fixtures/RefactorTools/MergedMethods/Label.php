<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergedMethods;

/**
 * A label with two makers that do the same job.
 */
final class Label
{
    private function __construct(public readonly string $text) {}

    /**
     * The label of the text.
     */
    public static function of(string $text): self
    {
        return new self($text);
    }

    /**
     * The label of the text, once more.
     */
    public static function ofText(string $text): self
    {
        return self::of($text);
    }

    /**
     * The text in capitals.
     */
    public function shouted(): self
    {
        return self::ofText(strtoupper($this->text));
    }
}

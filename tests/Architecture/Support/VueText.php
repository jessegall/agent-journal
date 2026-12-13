<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Text between the tags of a Vue template, with the values and comments in it as written.
 */
final readonly class VueText
{
    public function __construct(
        public string $text,
        public int $start,
        public int $end,
    ) {}

    /**
     * The text on one line, without its comments.
     */
    public function words(): string
    {
        $withoutComments = (string) preg_replace('/<!--.*?-->/s', '', $this->text);

        return trim((string) preg_replace('/\s+/', ' ', $withoutComments));
    }

    /**
     * Whether nothing but space and comments stands here.
     */
    public function isBlank(): bool
    {
        return $this->words() === '';
    }
}

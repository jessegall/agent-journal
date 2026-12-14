<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

/**
 * Where a text stands in a Vue or TypeScript file, and how its lookup is written there.
 */
final readonly class FrontendTextPosition
{
    /**
     * @param  int  $start
     * @param  int  $length
     * @param  string  $before  what stands before the lookup in place of the text, such as the start of an attribute
     * @param  string  $after  what stands after it
     * @param  string  $quote  the quote a key is written in
     * @param  array<string, string>  $arguments  the code of each value in the text, by its name
     */
    public function __construct(
        public int $start,
        public int $length,
        private string $before,
        private string $after,
        private string $quote,
        private array $arguments,
    ) {}

    /**
     * The code that looks the text up by its key.
     */
    public function translationOf(string $key): string
    {
        $values = [];

        foreach ($this->arguments as $name => $code) {
            $values[] = $name === $code ? $name : "{$name}: {$code}";
        }

        $argument = $values === [] ? '' : ', { '.implode(', ', $values).' }';

        return "{$this->before}translate({$this->quote}{$key}{$this->quote}{$argument}){$this->after}";
    }
}

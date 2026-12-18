<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where a text stands in a Vue or TypeScript file, and how its lookup is written there.
 */
final readonly class FrontendTextPosition
{
    /**
     * @param  int  $start
     * @param  int  $length
     * @param  string  $quote  the quote a key is written in
     * @param  array<string, string>  $arguments  the code of each value in the text, by its name
     * @param  Option<string>  $before  what stands before the lookup in place of the text, such as the start of an
     *                                  attribute; none when the lookup stands alone
     * @param  Option<string>  $after  what stands after it; none when nothing does
     */
    public function __construct(
        public int $start,
        public int $length,
        private string $quote,
        private array $arguments,
        private Option $before = new None(),
        private Option $after = new None(),
    ) {}

    /**
     * The code that looks the text up by its key.
     */
    public function translationOf(string $key): string
    {
        $pieces = [
            ...$this->before,
            "translate({$this->quote}{$key}{$this->quote}",
            ...$this->argumentText(),
            ')',
            ...$this->after,
        ];

        return implode($pieces);
    }

    /**
     * The values of the text as the lookup's second argument; none for a text without values.
     *
     * @return Option<string>
     */
    private function argumentText(): Option
    {
        $values = [];

        foreach ($this->arguments as $name => $code) {
            $values[] = $name === $code ? $name : "{$name}: {$code}";
        }

        if ($values === []) {
            return new None();
        }

        $list = implode(', ', $values);

        return new Some(", { {$list} }");
    }
}

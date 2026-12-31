<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Normalizer;

/**
 * The words of a text as they are compared: without capitals, punctuation and the lines it quotes from another text.
 */
final readonly class SpokenWords
{
    /**
     * A line that quotes another text.
     */
    private const string QUOTED_LINE = '/^\h*>/u';

    /**
     * Everything between two words.
     */
    private const string BETWEEN_WORDS = '/[^\p{L}\p{M}\p{N}]+/u';

    /**
     * @param  list<string>  $words
     */
    private function __construct(private array $words) {}

    /**
     * The words of the text.
     */
    public static function of(string $text): self
    {
        $own = preg_grep(self::QUOTED_LINE, explode("\n", $text), PREG_GREP_INVERT);
        $normal = (string) Normalizer::normalize(implode("\n", (array) $own), Normalizer::NFKC);
        $folded = mb_convert_case($normal, MB_CASE_FOLD);

        return new self(Str::of($folded)->split(self::BETWEEN_WORDS, flags: PREG_SPLIT_NO_EMPTY)->values()->all());
    }

    /**
     * Each word once.
     *
     * @return list<string>
     */
    public function distinct(): array
    {
        return array_values(array_unique($this->words));
    }

    /**
     * How many words there are.
     */
    public function count(): int
    {
        return count($this->words);
    }

    /**
     * The words with a space between each.
     */
    public function text(): string
    {
        return implode(' ', $this->words);
    }

    /**
     * The longest word, the first of several; none for a text without words.
     *
     * @return Option<string>
     */
    public function longest(): Option
    {
        $words = $this->words;

        usort($words, static fn (string $one, string $other): int => mb_strlen($other) <=> mb_strlen($one));

        return Option::fromValue(array_first($words));
    }

    /**
     * Whether the words of the phrase stand here next to each other, in their order.
     */
    public function hold(self $phrase): bool
    {
        return $phrase->words !== [] && str_contains($this->spaced(), $phrase->spaced());
    }

    /**
     * The words with a space around each.
     */
    private function spaced(): string
    {
        return ' '.implode(' ', $this->words).' ';
    }

    /**
     * The word or phrase as it is compared, and with the English plural of its last word.
     *
     * @param  string  $word
     * @return list<string>
     */
    public static function formsOf(string $word): array
    {
        $single = self::of($word)->text();
        $words = explode(' ', $single);

        $words[] = Str::plural((string) array_pop($words));

        return array_values(array_unique([$single, self::of(implode(' ', $words))->text()]));
    }
}

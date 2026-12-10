<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Enums\ScoreTier;
use App\Deprecated\Search\Exceptions\SearchWordsInvalid;
use Normalizer;
use Spatie\LaravelData\Dto;

/**
 * The words of one search, trimmed and in NFC, with their case-folded form. Several words are one literal phrase:
 * spaces, punctuation and underscores inside it match as they are.
 *
 * @deprecated
 */
final class SearchText extends Dto
{
    public const int CHARACTER_MINIMUM = 2;

    public const int CHARACTER_LIMIT = 200;

    private function __construct(
        public readonly string $text,
        public readonly string $folded,
    ) {}

    /**
     * @throws SearchWordsInvalid
     */
    public static function fromInput(string $input): self
    {
        $text = Normalizer::normalize(trim($input), Normalizer::FORM_C);
        $text = self::text($text, $input);
        $length = mb_strlen($text);

        if ($length < self::CHARACTER_MINIMUM) {
            throw SearchWordsInvalid::tooShort(self::CHARACTER_MINIMUM);
        }

        if ($length > self::CHARACTER_LIMIT) {
            throw SearchWordsInvalid::tooLong(self::CHARACTER_LIMIT);
        }

        return new self($text, self::fold($text));
    }

    /**
     * A text in the same form the words are compared in: NFC and case folded.
     */
    public static function fold(string $text): string
    {
        $normal = Normalizer::normalize($text, Normalizer::FORM_C);

        return mb_convert_case($normal === false ? $text : $normal, MB_CASE_FOLD);
    }

    /**
     * The character column the words start at in a text that holds them, ignoring case; 0 when only the folded
     * forms match.
     */
    public function columnIn(string $text): int
    {
        $found = mb_stripos($text, $this->text);

        if ($found === false) {
            return 0;
        }

        return $found;
    }

    public function isFoundIn(string $text): bool
    {
        return str_contains(self::fold($text), $this->folded);
    }

    /**
     * The highest title tier the title reaches, or null when the title does not hold the words at all.
     */
    public function titleTier(string $title): ScoreTier|null
    {
        $folded = self::fold(trim($title));

        if ($this->matchesFoldedText($folded)) {
            return ScoreTier::ExactTitle;
        }

        if ($this->matchesTextPrefix($folded)) {
            return ScoreTier::TitlePrefix;
        }

        if ($this->containsSearchText($folded)) {
            return ScoreTier::TitleContains;
        }

        return null;
    }

    public function equals(self $other): bool
    {
        return $this->folded === $other->folded;
    }

    private static function text(string|false $text, string $input): string
    {
        if ($text !== false) {
            return $text;
        }

        return trim($input);
    }

    private function matchesTextPrefix(string $folded): bool
    {
        return str_starts_with($folded, $this->folded);
    }

    private function containsSearchText(string $folded): bool
    {
        return str_contains($folded, $this->folded);
    }

    private function matchesFoldedText(string $folded): bool
    {
        return $folded === $this->folded;
    }
}

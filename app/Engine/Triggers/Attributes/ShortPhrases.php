<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Attributes;

use App\Engine\Texts\OneLine;
use App\Engine\Triggers\SpokenWords;
use Attribute;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Marks a list whose every value is a word or a phrase of a few words, of at most 80 characters.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ShortPhrases extends CustomValidationAttribute implements ValidationRule
{
    /**
     * The most characters a phrase has.
     */
    public const int LONGEST_PHRASE = 80;

    /**
     * The most words a phrase has.
     */
    public const int MOST_WORDS_IN_PHRASE = 5;

    /**
     * {@inheritDoc}
     *
     * @return list<string|ValidationRule>
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return ['array', $this];
    }

    /**
     * Fails the list when one of its values is no short phrase.
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! array_all((array) $value, self::isShortPhrase(...))) {
            $fail(__('core.triggers.refused.not_a_phrase'));
        }
    }

    /**
     * Whether the value holds at least one word, not too many of them and not too long.
     */
    private static function isShortPhrase(mixed $phrase): bool
    {
        $isOneLine = is_string($phrase) && preg_match(OneLine::PATTERN, $phrase) === 1;

        if (! $isOneLine || mb_strlen($phrase) > self::LONGEST_PHRASE) {
            return false;
        }

        $count = SpokenWords::of($phrase)->count();

        return $count >= 1 && $count <= self::MOST_WORDS_IN_PHRASE;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * Makes one plain line of a text a service wrote about itself: no markup, no hidden characters and not too long.
 */
final readonly class OutsideText
{
    /**
     * Characters a text from outside never keeps: control and direction marks.
     */
    private const string HIDDEN_CHARACTERS = '/[\p{Cc}\p{Cf}]+/u';

    /**
     * The text as one line of at most the characters; none for a value that is no text or holds nothing to read.
     *
     * @param  mixed  $value
     * @param  int  $characterLimit
     * @return Option<string>
     */
    public static function plain(mixed $value, int $characterLimit): Option
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
            return new None();
        }

        $visible = (string) preg_replace(self::HIDDEN_CHARACTERS, ' ', strip_tags($value));
        $line = Str::limit(Str::squish($visible), $characterLimit);

        return Option::fromValue($line);
    }

    /**
     * Whether the text holds the words searched for; every text does when there are none.
     *
     * @param  string  $text
     * @param  Option<string>  $words
     * @return bool
     */
    public static function holds(string $text, Option $words = new None()): bool
    {
        return $words->map(Str::contains($text, ?, true))->getOrElse(true);
    }
}

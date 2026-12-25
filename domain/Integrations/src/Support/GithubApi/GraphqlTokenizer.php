<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Cuts the text of a GraphQL request into its tokens. It is strict: a text with anything it does not know has none.
 */
final class GraphqlTokenizer
{
    /**
     * Every token of the language: texts, comments, a spread, names, numbers, marks, and what separates them.
     */
    private const string TOKEN = '/\G(?:"[^"\\\\\r\n]*+(?:\\\\.[^"\\\\\r\n]*+)*+"|#[^\r\n]*|\.\.\.|[A-Za-z_]\w*'
        .'|-?\d[\w.+-]*|[{}()\[\]:!$@=|&]|[\s,]+)/u';

    /**
     * The mark around a text of several lines. How GitHub reads its end is not certain, so nothing with it goes on.
     */
    private const string LONG_TEXT = '"""';

    /**
     * The tokens that mean something, in their order; none when the text holds anything else.
     *
     * @param  string  $text
     * @return Option<list<string>>
     */
    public static function tokensOf(string $text): Option
    {
        if (str_contains($text, self::LONG_TEXT)) {
            return new None();
        }

        if (! preg_match_all(self::TOKEN, $text, $found) || implode($found[0]) !== $text) {
            return new None();
        }

        $tokens = array_filter(
            $found[0],
            static fn (string $token): bool => filled(trim($token, ", \t\r\n")) && $token[0] !== '#',
        );

        return new Some(array_values($tokens));
    }
}

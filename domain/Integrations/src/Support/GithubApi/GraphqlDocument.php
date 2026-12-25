<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A GraphQL request, read far enough to name every change it makes. It is strict: a request with anything it does not know
 * has no list of changes, so nobody takes it for one that only reads.
 */
final class GraphqlDocument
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
     * The words that begin a definition which changes nothing.
     */
    private const array READING_WORDS = ['query', 'subscription', 'fragment'];

    private const array OPENING_MARKS = ['{', '(', '['];

    private const array CLOSING_MARKS = ['}', ')', ']'];

    /**
     * The place of the token that is read next.
     */
    private int $next = 0;

    /**
     * @param  list<string>  $tokens
     */
    private function __construct(private readonly array $tokens) {}

    /**
     * The names of the changes the request makes, empty for one that only reads; none when it cannot be read whole.
     *
     * @param  string  $text
     * @return Option<list<string>>
     */
    public static function mutationsIn(string $text): Option
    {
        return self::tokensOf($text)->flatMap(static fn (array $tokens): Option => new self($tokens)->mutations());
    }

    /**
     * The tokens that mean something, in their order; none when the text holds anything else.
     *
     * @param  string  $text
     * @return Option<list<string>>
     */
    private static function tokensOf(string $text): Option
    {
        if (str_contains($text, self::LONG_TEXT)) {
            return new None();
        }

        if (! preg_match_all(self::TOKEN, $text, $found) || implode($found[0]) !== $text) {
            return new None();
        }

        $tokens = array_filter(
            $found[0],
            static fn (string $token): bool => trim($token, ", \t\r\n") !== '' && $token[0] !== '#',
        );

        return new Some(array_values($tokens));
    }

    /**
     * Reads one definition after another and gathers the changes.
     *
     * @return Option<list<string>>
     */
    private function mutations(): Option
    {
        $names = [];

        while ($this->next < count($this->tokens)) {
            $word = $this->token();

            if ($word === 'mutation') {
                $fields = $this->skipTo('{') ? $this->fields() : new None();

                if ($fields->isEmpty()) {
                    return new None();
                }

                array_push($names, ...$fields->getOrElse([]));

                continue;
            }

            $isReading = $word === '{' || in_array($word, self::READING_WORDS, true);

            if (! $isReading || ! $this->skipTo('{') || ! $this->skipGroup()) {
                return new None();
            }
        }

        return new Some($names);
    }

    /**
     * The names of the fields in the group that opens here, by their own names and not by those the request gives them;
     * none for a group with a fragment, or one that never closes.
     *
     * @return Option<list<string>>
     */
    private function fields(): Option
    {
        $names = [];

        $this->next++;

        while ($this->token() !== '}') {
            $name = $this->token();

            $this->next++;

            if ($this->token() === ':') {
                $this->next++;

                $name = $this->token();

                $this->next++;
            }

            if (! preg_match('/^[A-Za-z_]\w*$/', $name) || ! $this->skipDetails()) {
                return new None();
            }

            $names[] = $name;
        }

        $this->next++;

        return new Some($names);
    }

    /**
     * Goes past the arguments, the directives and the fields of a field; whether each of them closes.
     */
    private function skipDetails(): bool
    {
        while (in_array($this->token(), ['(', '{', '@'], true)) {
            if ($this->token() === '@') {
                $this->next += 2;

                continue;
            }

            if (! $this->skipGroup()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Goes to the next mark of its kind that stands in no group; whether there is one.
     */
    private function skipTo(string $mark): bool
    {
        while ($this->token() !== $mark) {
            $isPassed = in_array($this->token(), self::OPENING_MARKS, true) ? $this->skipGroup() : $this->skipOne();

            if (! $isPassed) {
                return false;
            }
        }

        return true;
    }

    /**
     * Goes past the token; whether there was one.
     */
    private function skipOne(): bool
    {
        $this->next++;

        return $this->next < count($this->tokens);
    }

    /**
     * Goes past the group that opens here, with every group in it; whether it closes.
     */
    private function skipGroup(): bool
    {
        $depth = 0;

        do {
            $token = $this->token();

            if (in_array($token, self::OPENING_MARKS, true)) {
                $depth++;
            }

            if (in_array($token, self::CLOSING_MARKS, true)) {
                $depth--;
            }

            $this->next++;
        } while ($depth > 0 && $this->next < count($this->tokens));

        return $depth === 0;
    }

    /**
     * The token that is read next; an empty one after the last, which is no name and no mark.
     */
    private function token(): string
    {
        return $this->tokens[$this->next] ?? '';
    }
}

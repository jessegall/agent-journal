<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;

/**
 * One piece of CSS: a token, or a function or block with the pieces inside it.
 */
final class CssPiece
{
    private const string EMPTY_TEXT = '';

    /**
     * @var list<CssPiece>
     */
    public array $inside = [];

    /**
     * @param  CssType  $type
     * @param  string  $value  the words of the piece with its escapes read
     * @param  bool  $isId  whether a hash is also a name on its own
     * @param  Option<string>  $unit  what follows the digits of a number
     */
    public function __construct(
        public CssType $type,
        public string $value = self::EMPTY_TEXT,
        public readonly bool $isId = false,
        public readonly Option $unit = new None(),
    ) {}

    /**
     * The pieces cut at each separator.
     *
     * @param  list<CssPiece>  $pieces
     * @param  CssType  $separator
     * @return list<list<CssPiece>>
     */
    public static function split(array $pieces, CssType $separator): array
    {
        $parts = [[]];

        foreach ($pieces as $piece) {
            if ($piece->type === $separator) {
                $parts[] = [];

                continue;
            }

            $parts[count($parts) - 1][] = $piece;
        }

        return $parts;
    }

    /**
     * Whether the list begins with the word of an at-rule.
     *
     * @param  list<CssPiece>  $pieces
     * @return bool
     */
    public static function startsAtRule(array $pieces): bool
    {
        return $pieces !== [] && $pieces[0]->type === CssType::AtKeyword;
    }

    /**
     * Whether the piece says nothing before a statement: space, a comment or a semicolon.
     */
    public function isBetweenStatements(): bool
    {
        return $this->isSpace() || $this->type === CssType::Semicolon;
    }

    /**
     * Whether the piece is the semicolon that ends a statement; in a top-level block only an at-rule ends so.
     */
    public function endsStatement(bool $isAtRule, bool $isTopLevel): bool
    {
        return $this->type === CssType::Semicolon && ($isAtRule || ! $isTopLevel);
    }

    /**
     * Makes the piece an address that stays, without quotes.
     */
    public function becomeUrl(string $address): void
    {
        $this->type = CssType::Url;
        $this->value = $address;
        $this->inside = [];
    }

    /**
     * Replaces the pieces inside it with what the change gives for them.
     *
     * @param  Closure(list<CssPiece>): list<CssPiece>  $change
     * @return self
     */
    public function changeInside(Closure $change): self
    {
        $this->inside = $change($this->inside);

        return $this;
    }

    /**
     * Whether the piece is whitespace.
     */
    public function isSpace(): bool
    {
        return $this->type->isOneOf(CssType::Whitespace, CssType::Comment);
    }

    /**
     * Whether the piece is neither space nor a comment.
     */
    public function isWord(): bool
    {
        $isBetweenWords = $this->isSpace();

        return ! $isBetweenWords;
    }

    /**
     * Whether the piece is this delimiter.
     */
    public function isDelim(string $delim): bool
    {
        return $this->type === CssType::Delim && $this->value === $delim;
    }
}
